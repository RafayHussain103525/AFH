import asyncio
import os

for k in ("LANGSMITH_API_KEY", "LANGCHAIN_API_KEY"):
    os.environ.pop(k, None)

import uuid

from langsmith import aevaluate
from langsmith.schemas import Example


async def target(x):
    print("TARGET CALLED", x["q"], flush=True)
    return {"answer": "ok"}


def ev(run, ex):
    print("EVALUATOR CALLED", ex.inputs, flush=True)
    return {"key": "x", "score": 1}


async def main():
    n = 0
    async for r in await aevaluate(
        target,
        data=[Example(id=uuid.uuid4(), inputs={"q": "hi"}, outputs={"facts": ["a"]})],
        evaluators=[ev],
        upload_runs=False,
        experiment_prefix="afh-test4",
        max_concurrency=1,
    ):
        n += 1
        print("RESULT", {k: r[k] for k in r}, flush=True)
    print("TOTAL", n)


asyncio.run(main())
