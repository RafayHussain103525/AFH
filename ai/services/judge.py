"""Live LLM judge for answers shown to real users (stored on chat_messages)."""
from __future__ import annotations

from services.gemini_client import generate_json


async def judge_answer(query: str, context: str, answer: str) -> dict | None:
    try:
        data = await generate_json(
            f"QUERY:\n{query}\n\nCONTEXT GIVEN TO THE ASSISTANT:\n{context[:5000]}\n\nASSISTANT ANSWER:\n{answer}\n\n"
            "Score the ANSWER: groundedness, relevance, clarity. Each 0-10.\n"
            'Respond ONLY as JSON: {"groundedness": 0, "relevance": 0, "clarity": 0, "overall": 0, "explanation": "one short sentence"}',
            system="You are an impartial evaluator of hospital assistant answers. Be strict about invented facts and unsafe medical advice.",
            max_tokens=500,
        )
    except Exception:
        return None
    if not data:
        return None

    def num(v):
        try:
            return float(v)
        except Exception:
            return 0.0

    overall = num(data.get("overall")) or (num(data.get("groundedness")) + num(data.get("relevance")) + num(data.get("clarity"))) / 3
    return {
        "groundedness": num(data.get("groundedness")), "relevance": num(data.get("relevance")),
        "clarity": num(data.get("clarity")), "overall": overall,
        "explanation": str(data.get("explanation") or "")[:500],
    }
