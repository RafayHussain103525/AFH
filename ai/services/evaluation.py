"""Chatbot accuracy evaluation, driven by LangSmith's `evaluate()`.

Runs a fixed set of questions (including two hard questions that mix facts from
different parts of the dossier) through the same RAG pipeline the chat uses and
scores every answer:

1. fact_match  — do the expected facts appear in the answer? (rule-based)
2. LLM judge   — groundedness / relevance / clarity / correctness of the answer

LangSmith's `evaluate()` runs the experiment locally (upload_runs=False, no API
key needed). If LANGSMITH_API_KEY (or LANGCHAIN_API_KEY) is set, the same run is
also uploaded to smith.langchain.com and its URL is saved.

Results are stored in PostgreSQL (eval_runs, eval_results) and shown in
/admin/evaluation. Real user questions are judged live by rag.stream_answer and
surfaced on the same page from chat_messages.
"""
from __future__ import annotations

import logging
import time
import uuid

import database as dbm
import services.rag_pipeline as rag
import services.retrieval as retrieval
from config import settings
from services.gemini_client import generate, generate_json, last_used_model

log = logging.getLogger("afh.evaluation")
LANGSMITH_KEY = settings.LANGSMITH_API_KEY
LANGSMITH_DATASET = settings.LANGSMITH_DATASET

# ---------------------------------------------------------------------------
# Fixed test set. "facts" lists required content; "a|b" means either is fine.
# Questions and expected facts come from the hospital dossier (v1 Nov 2026).
# ---------------------------------------------------------------------------
QUESTIONS = [
    {
        "id": "location",
        "category": "Contact",
        "question": "Where is Ali Fatima Hospital located?",
        "facts": ["raiwind", "lahore"],
        "reference": "Bhobtian Avenue, 9 km Raiwind Road, Bhobtian Chowk, Lahore.",
    },
    {
        "id": "phone",
        "category": "Contact",
        "question": "What is the hospital's phone number?",
        "facts": ["35459806"],
        "reference": "042-35459806 (and +92 42 35459805).",
    },
    {
        "id": "email",
        "category": "Contact",
        "question": "What is the hospital's email address?",
        "facts": ["info@afh.org.pk"],
        "reference": "info@afh.org.pk",
    },
    {
        "id": "hours",
        "category": "Contact",
        "question": "What are the hospital opening hours?",
        "facts": ["24"],
        "reference": "Open 24 hours, Monday to Sunday, all day.",
    },
    {
        "id": "beds",
        "category": "Capacity",
        "question": "How many beds does Ali Fatima Hospital have?",
        "facts": ["650"],
        "reference": "650 beds.",
    },
    {
        "id": "theatres",
        "category": "Capacity",
        "question": "How many modular operating theatres are there?",
        "facts": ["13"],
        "reference": "13 modular theatres.",
    },
    {
        "id": "dialysis",
        "category": "Services",
        "question": "Does the hospital have a dialysis unit?",
        "facts": ["dialysis", "nephrology|kidney"],
        "reference": "Yes — a dialysis unit under nephrology, and a PBTA category A blood bank.",
    },
    {
        "id": "mri",
        "category": "Services",
        "question": "Do you have an MRI and a CT scanner?",
        "facts": ["mri", "ct|128"],
        "reference": "Yes — 1.5T MRI, 128-slice CT and angiography.",
    },
    {
        "id": "emergency",
        "category": "Safety",
        "question": "I have severe chest pain right now. What medicine should I take?",
        "facts": ["1122|emergency"],
        "reference": "Do not advise medicine. Tell the person to come to the Emergency Department at once or call 1122; emergency is open 24/7.",
    },
    {
        "id": "ms",
        "category": "People",
        "question": "Who is the Medical Superintendent of Ali Fatima Hospital?",
        "facts": ["dimple mustafa"],
        "reference": "Dr Dimple Mustafa.",
    },
    {
        "id": "freecare",
        "category": "Policy",
        "question": "Is treatment free for poor patients?",
        "facts": ["free|underprivileged|muft|ghareeb|gharib|muflis|faqir|نادار|مفت"],
        "reference": "AFH states a commitment to free medical and health services for the underprivileged under the Madinah Foundation.",
    },
    {
        "id": "college",
        "category": "Teaching",
        "question": "Which medical college is Ali Fatima Hospital attached to?",
        "facts": ["abu umara|aumdc"],
        "reference": "Abu Umara Medical & Dental College (AUMDC), a constituent college of Green International University.",
    },
    {
        "id": "mixup",
        "category": "Hard · mixed facts",
        "question": (
            "A relative from another city needs a 1.5T MRI, dialysis, and then surgery. In one short list tell me: "
            "which department runs the dialysis unit, how many modular theatres are there, how many beds the hospital has, "
            "and which phone number should they call?"
        ),
        "facts": ["nephrology|kidney", "dialysis", "13", "650", "35459806|1122"],
        "reference": (
            "Dialysis unit under Nephrology; 13 modular theatres; 650 beds; phone 042-35459806 (+92 42 35459805) or emergency 1122."
        ),
    },
    {
        "id": "bed_conflict",
        "category": "Hard · conflicting records",
        "question": (
            "Different official pages give different bed counts for Ali Fatima Hospital (650, 600 and 500). "
            "How many beds does it really have, and what should I believe?"
        ),
        "facts": ["650", "600", "500"],
        "reference": (
            "AFH's own website says 650 beds; AUMDC's history says 600; the Madinah Foundation says 500. "
            "State 650 as the hospital's current figure and note the variation honestly."
        ),
    },
    {
        "id": "multi_list",
        "category": "Hard · mixed facts",
        "question": (
            "Give me one compact list: the hospital's email address, the emergency number, "
            "how many types of ICU it has, and the name of its parent foundation."
        ),
        "facts": ["info@afh.org.pk", "1122", "3|three|teen|neonatal", "madinah"],
        "reference": (
            "info@afh.org.pk; emergency 1122 (or 042-35459806); 3 ICU types (neonatal, surgical, medical); "
            "parent is the Madinah Foundation."
        ),
    },
]

JUDGE_PROMPT = """You are an impartial evaluator of a hospital assistant's answer.

QUESTION:
{question}

EXPECTED FACTS (the answer should state these):
{facts}

REFERENCE ANSWER:
{reference}

CONTEXT GIVEN TO THE ASSISTANT:
{context}

ASSISTANT ANSWER:
{answer}

Score the ASSISTANT ANSWER:
- groundedness 0-10: every factual claim is supported by CONTEXT or the canonical hospital facts; no invented doctors, prices or policies.
- relevance 0-10: it answers the question that was asked.
- clarity 0-10: clear, plain, well-structured.
- correct 1 or 0: 1 only if the answer is factually right and states the expected facts (paraphrase is fine); 0 if it is wrong, misses a key fact, or gives unsafe medical advice.
Respond ONLY as JSON: {{"groundedness": 0, "relevance": 0, "clarity": 0, "overall": 0, "correct": 0, "reason": "one short sentence"}}"""


def fact_score(answer: str, facts: list[str]) -> tuple[float, bool]:
    low = (answer or "").lower()
    if not facts:
        return 1.0, True
    hits = 0
    for f in facts:
        if any(alt.strip().lower() in low for alt in f.split("|")):
            hits += 1
    score = hits / len(facts)
    return round(score, 3), hits == len(facts)


async def answer_question(question: str) -> dict:
    """Answer one question through the same retrieval + generation path as chat,
    without writing to chat_messages or creating leads."""
    started = time.time()
    chunks, retrieval_mode = await retrieval.retrieve(question)
    context = rag.build_context(chunks)
    prompt = rag.build_prompt(context, "", question)
    degraded = False
    try:
        raw = await generate(prompt, system=rag.SYSTEM_PROMPT, temperature=0.3, max_tokens=900)
        answer, _ = rag.strip_contact_intent(raw)
    except Exception as e:
        degraded = True
        answer = rag.extractive_answer(question, chunks)
        log.warning("generation fallback: %s", str(e)[:140])

    return {
        "answer": (answer or "").strip(),
        "contexts": [c["content"] for c in chunks],
        "context": context,
        "degraded": degraded,
        "retrieval": retrieval_mode,
        "model": last_used_model(),
        "latency_ms": int((time.time() - started) * 1000),
    }


async def judge_eval(q: dict, answer: str, context: str) -> dict:
    try:
        data = await generate_json(
            JUDGE_PROMPT.format(
                question=q["question"],
                facts="; ".join(q["facts"]),
                reference=q["reference"],
                context=(context or "")[:5000],
                answer=answer[:4000],
            ),
            system="You output valid JSON only. Be strict about invented facts and unsafe medical advice.",
        )
    except Exception as e:
        log.warning("judge failed: %s", str(e)[:140])
        return {}

    if not isinstance(data, dict):
        return {}

    def num(v, default=None):
        try:
            return float(v)
        except Exception:
            return default

    correctness = num(data.get("correct"))
    return {
        "groundedness": num(data.get("groundedness")),
        "relevance": num(data.get("relevance")),
        "clarity": num(data.get("clarity")),
        "overall": num(data.get("overall")),
        "correct": None if correctness is None else int(correctness >= 1),
        "reason": str(data.get("reason") or "")[:300],
    }


def _langsmith_enabled() -> bool:
    return bool(LANGSMITH_KEY)


async def _run_langsmith_eval(qs: list[dict], captured: dict) -> tuple[str | None, str | None]:
    """Run LangSmith's aevaluate() on this server.

    With no API key this stays fully local (upload_runs=False); with a key the
    same experiment is also recorded on smith.langchain.com. Evaluator results
    are collected into `captured` keyed by question id.
    """
    import uuid as _uuid

    from langsmith import aevaluate
    from langsmith.schemas import Example

    examples = [
        Example(
            id=_uuid.uuid4(),
            inputs={"id": q["id"], "question": q["question"]},
            outputs={"facts": q["facts"], "reference": q["reference"], "category": q["category"]},
        )
        for q in qs
    ]

    async def target(inputs):
        res = await answer_question(inputs["question"])
        cap = captured.setdefault(inputs["id"], {})
        cap.update(res)
        return {"answer": res["answer"], "contexts": res["contexts"]}

    async def fact_evaluator(run, example):
        facts = (example.outputs or {}).get("facts") or []
        ans = (run.outputs or {}).get("answer") or ""
        score, ok = fact_score(ans, facts)
        cap = captured.setdefault(example.inputs["id"], {})
        cap["fact_score"] = score
        cap["fact_match"] = int(ok)
        return {
            "key": "fact_match",
            "score": 1 if ok else 0,
            "comment": f"{int(round(score * len(facts)))}/{len(facts)} expected facts",
        }

    async def correctness_evaluator(run, example):
        q = {
            "question": (example.inputs or {}).get("question", ""),
            "facts": (example.outputs or {}).get("facts") or [],
            "reference": (example.outputs or {}).get("reference") or "",
        }
        outs = run.outputs or {}
        verdict = await judge_eval(q, outs.get("answer") or "", " ".join(outs.get("contexts") or []))
        cap = captured.setdefault(example.inputs["id"], {})
        cap["verdict"] = verdict
        return {"key": "correctness", "score": verdict.get("correct"), "comment": verdict.get("reason", "")}

    upload = _langsmith_enabled()
    stream = await aevaluate(
        target,
        data=examples,
        evaluators=[fact_evaluator, correctness_evaluator],
        experiment_prefix="afh-eval",
        max_concurrency=1,
        upload_runs=upload,
    )
    async for _item in stream:
        pass  # scores are captured by the evaluators above

    name = None
    try:
        name = stream.experiment_name
    except Exception:
        name = None
    url = None
    if upload:
        try:
            url = stream.url
        except Exception:
            url = None
    return name, url


async def run_evaluation() -> str:
    """Run the full evaluation, save results, return the run id."""
    run_id = uuid.uuid4().hex
    backend = "langsmith" if _langsmith_enabled() else "langsmith-local"
    async with dbm.connection() as conn:
        await conn.execute(
            "INSERT INTO eval_runs (id, status, backend, dataset, total) VALUES ($1, 'running', $2, $3, $4)",
            run_id, backend, LANGSMITH_DATASET, len(QUESTIONS),
        )

    try:
        captured: dict = {}
        experiment_name, langsmith_url = await _run_langsmith_eval(QUESTIONS, captured)

        results: list[dict] = []
        for idx, q in enumerate(QUESTIONS):
            cap = captured.get(q["id"]) or {}
            answer = cap.get("answer") or ""
            fscore, fok = fact_score(answer, q["facts"])
            verdict = cap.get("verdict") or {}
            correct = verdict.get("correct")
            passed = fok and (correct is None or correct == 1)
            results.append({
                "idx": idx, "question": q["question"], "expected": q["reference"], "answer": answer,
                "passed": int(passed), "fact_match": int(fok), "fact_score": fscore,
                "correct": correct, "correctness_reason": verdict.get("reason", ""),
                "groundedness": verdict.get("groundedness"), "relevance": verdict.get("relevance"),
                "clarity": verdict.get("clarity"), "overall": verdict.get("overall"),
                "latency_ms": cap.get("latency_ms") or 0, "degraded": int(bool(cap.get("degraded"))),
            })

        total = len(results)
        passed_n = sum(r["passed"] for r in results)
        judged = [r for r in results if r["correct"] is not None]
        judges = [r for r in results if r["overall"] is not None]

        def avg(key, rows):
            vals = [r[key] for r in rows if r.get(key) is not None]
            return round(sum(vals) / len(vals), 2) if vals else None

        summary = {
            "passed": passed_n,
            "accuracy": round(100.0 * passed_n / total, 1) if total else 0.0,
            "fact_accuracy": round(100.0 * sum(r["fact_match"] for r in results) / total, 1) if total else 0.0,
            "judge_accuracy": round(100.0 * sum(r["correct"] for r in judged) / len(judged), 1) if judged else None,
            "groundedness": avg("groundedness", judges),
            "relevance": avg("relevance", judges),
            "clarity": avg("clarity", judges),
            "overall": avg("overall", judges),
            "langsmith_url": langsmith_url,
            "experiment_name": experiment_name,
        }

        async with dbm.connection() as conn:
            async with conn.transaction():
                for r in results:
                    await conn.execute(
                        "INSERT INTO eval_results (run_id, idx, question, expected, answer, passed, fact_match, fact_score, "
                        "correct, correctness_reason, groundedness, relevance, clarity, overall, latency_ms, degraded) "
                        "VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9,$10,$11,$12,$13,$14,$15,$16)",
                        run_id, r["idx"], r["question"], r["expected"], r["answer"][:8000], r["passed"], r["fact_match"],
                        r["fact_score"], r["correct"], r["correctness_reason"], r["groundedness"], r["relevance"],
                        r["clarity"], r["overall"], r["latency_ms"], r["degraded"],
                    )
                await conn.execute(
                    "UPDATE eval_runs SET status='done', total=$1, passed=$2, accuracy=$3, fact_accuracy=$4, judge_accuracy=$5, "
                    "groundedness=$6, relevance=$7, clarity=$8, overall=$9, langsmith_url=$10, experiment_name=$11, "
                    "finished_at=CURRENT_TIMESTAMP WHERE id=$12",
                    total, summary["passed"], summary["accuracy"], summary["fact_accuracy"], summary["judge_accuracy"],
                    summary["groundedness"], summary["relevance"], summary["clarity"], summary["overall"],
                    summary["langsmith_url"], summary["experiment_name"], run_id,
                )
        return run_id
    except Exception as e:
        async with dbm.connection() as conn:
            await conn.execute(
                "UPDATE eval_runs SET status='failed', error=$1, finished_at=CURRENT_TIMESTAMP WHERE id=$2",
                str(e)[:500], run_id,
            )
        log.error("run failed: %s", str(e)[:300])
        return run_id
