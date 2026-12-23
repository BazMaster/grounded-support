# 1. Record only the calls to models

**Problem.** CI has to measure answer quality without a key, a GPU or an hour of waiting.

**Options.**
1. Save final answers and score them. Simple, but then CI does not test our code.
2. Run a tiny model in CI. Slow, and its quality says nothing about the real model.
3. Save the raw responses of the models (JSON and vectors) and run everything else for real.

**Choice.** Option 3. A recording is found by a hash of the full request.

**Cost.** Every change of a prompt or a document needs a machine with Ollama to record again. CI cannot see changes in the model itself; `docs/evaluation.md` says so.
