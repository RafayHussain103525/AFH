"""
RAGAS evaluation for Fatima Care AI.

Reads data/eval-dataset.json (produced by `bun scripts/collect.mjs`, which runs the
real pipeline and records the answer plus the exact retrieved contexts), scores it
with the four standard RAGAS metrics, and writes data/eval-latest.json for the
admin dashboard.

    bun run eval

Metrics
  faithfulness        — are the answer's claims supported by the retrieved context?
  answer_relevancy    — does the answer address the question? (embedding similarity
                        between the question and questions generated from the answer)
  context_precision   — are the retrieved chunks actually relevant, ranked well?
  context_recall      — do the retrieved chunks contain what the reference needs?
"""
import json
import os
import sys
from datetime import datetime, timezone
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
DATA = ROOT / "data"
DATASET = DATA / "eval-dataset.json"
OUT = DATA / "eval-latest.json"


def load_env():
    env_path = ROOT / ".env"
    if not env_path.exists():
        return
    for line in env_path.read_text(encoding="utf-8").splitlines():
        line = line.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        key, value = line.split("=", 1)
        os.environ.setdefault(key.strip(), value.strip())


def main() -> int:
    load_env()
    api_key = os.environ.get("GEMINI_API_KEY", "")
    if not api_key:
        print("✖ GEMINI_API_KEY is not set (check .env)")
        return 1
    os.environ["GOOGLE_API_KEY"] = api_key

    if not DATASET.exists():
        print("✖ Missing data/eval-dataset.json — run `bun scripts/collect.mjs` first.")
        return 1

    payload = json.loads(DATASET.read_text(encoding="utf-8"))
    rows = [r for r in payload.get("rows", []) if r.get("answer") and r.get("contexts")]
    if not rows:
        print("✖ No scored rows in the dataset (empty answers or contexts).")
        return 1

    from ragas import EvaluationDataset, SingleTurnSample, evaluate
    from ragas.embeddings import LangchainEmbeddingsWrapper
    from ragas.llms import LangchainLLMWrapper
    from ragas.metrics import (
        AnswerRelevancy,
        Faithfulness,
        LLMContextPrecisionWithReference,
        LLMContextRecall,
    )
    from langchain_google_genai import ChatGoogleGenerativeAI, GoogleGenerativeAIEmbeddings

    model_name = os.environ.get("GEMINI_MODEL", "gemini-2.5-flash")
    llm = LangchainLLMWrapper(
        ChatGoogleGenerativeAI(
            model=model_name,
            temperature=0.0,
            max_retries=8,
            timeout=120,
            api_key=api_key,
        )
    )
    embeddings = LangchainEmbeddingsWrapper(
        GoogleGenerativeAIEmbeddings(
            model="models/gemini-embedding-001",
            api_key=api_key,
        )
    )

    samples = [
        SingleTurnSample(
            user_input=r["question"],
            response=r["answer"],
            retrieved_contexts=r["contexts"][:6],
            reference=r.get("reference", ""),
        )
        for r in rows
    ]
    dataset = EvaluationDataset(samples=samples)

    metrics = [
        Faithfulness(llm=llm),
        AnswerRelevancy(llm=llm, embeddings=embeddings, strictness=2),
        LLMContextPrecisionWithReference(llm=llm),
        LLMContextRecall(llm=llm),
    ]

    print(f"→ Scoring {len(samples)} answers with RAGAS ({model_name})… this takes a few minutes.")
    result = evaluate(
        dataset=dataset,
        metrics=metrics,
        llm=llm,
        embeddings=embeddings,
        batch_size=1,
        show_progress=True,
        raise_exceptions=False,
    )

    frame = result.to_pandas()
    keys = {
        "faithfulness": "faithfulness",
        "answer_relevancy": "answer_relevancy",
        "context_precision": "llm_context_precision_with_reference",
        "context_recall": "context_recall",
    }

    def num(value):
        try:
            if value is None:
                return 0.0
            return round(float(value), 4)
        except (TypeError, ValueError):
            return 0.0

    out_rows = []
    for i, r in enumerate(rows):
        row = frame.iloc[i] if i < len(frame) else None
        entry = {"question": r["question"], "id": r.get("id"), "judge": r.get("judge")}
        for label, column in keys.items():
            column = column if column in frame.columns else label
            entry[label] = num(row[column]) if row is not None and column in frame.columns else 0.0
        out_rows.append(entry)

    def mean(label):
        values = [x[label] for x in out_rows if x.get(label) is not None]
        return round(sum(values) / len(values), 4) if values else 0.0

    scores = {label: mean(label) for label in keys}
    scores["overall"] = round(sum(scores.values()) / len(scores), 4)

    output = {
        "ran_at": datetime.now(timezone.utc).isoformat(),
        "model": model_name,
        "framework": "ragas",
        "framework_version": _ragas_version(),
        "questions": len(out_rows),
        "scores": scores,
        "rows": out_rows,
    }
    OUT.write_text(json.dumps(output, indent=2), encoding="utf-8")

    print("\n──────── RAGAS results ────────")
    for label, value in scores.items():
        print(f"  {label:<20} {value * 100:5.1f}%")
    print(f"\n✓ Written to {OUT.relative_to(ROOT)}")
    return 0


def _ragas_version() -> str:
    try:
        import ragas

        return getattr(ragas, "__version__", "unknown")
    except Exception:
        return "unknown"


if __name__ == "__main__":
    sys.exit(main())
