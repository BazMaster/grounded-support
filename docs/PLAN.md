# Plan: v0.1.0

## Goal

A support assistant for an invented shop. It answers only from the shop's documents, shows the exact passage behind each statement, refuses when the documents have no answer, and measures all of that in CI.

## Scope

In: hybrid search, verified citations, refusal and handoff to a person, a question set with traps, evaluation of several versions, recorded answers for CI and the demo, read-only MCP tools, a chat page and a quality page, an optional paid provider with a spending limit.

Out: model training, several agents inside the product, accounts, document upload in the browser, a general AI platform.

## Architecture

```
knowledge/*.md ─► import ─► passages (text + full-text index + embedding) in PostgreSQL
                                  │
question ─► hybrid search ─► top passages ─► model (JSON) ─► verifier ─► answer with quotes
                                                              │
                                                              └► refusal or clarification ─► handoff
```

| Part | Responsibility |
|---|---|
| `app/Knowledge` | Read documents, split them, flag instruction-like text, search |
| `app/Models` + `app/Ai` | Talk to Ollama or the paid provider, record and replay responses, spending limit |
| `app/Answering` | Build the prompt, check every citation, decide: answer, clarify or refuse |
| `app/Evaluation` | Run the question set, score it with fixed rules, compare versions, CI gate |
| `app/Mcp` | Three read-only tools |
| `frontend/` | Vue chat and quality pages |

**Record and replay.** Only calls to models are recorded (embeddings and raw model text). Search, prompt building, citation checks and scoring run for real in CI. A recording is found by a hash of the full request, so changing a prompt or a document without recording again fails CI.

## Stages and acceptance criteria

1. **Skeleton and documents.** `docker compose up` serves the app; documents are imported and split; tests run.
2. **Question set.** 40-60 questions in a development part and a test part; reviewed by an agent that did not write it, before the answering code exists.
3. **Search.** Keyword, vector and hybrid search measured on their own (recall@k, MRR).
4. **Answers.** No answer object can exist without a verified citation; refusal and handoff work.
5. **Evaluation.** Several versions compared on the test part; report files; CI gate on recordings.
6. **MCP and interface.** Read-only tools; chat and quality pages checked in a browser.
7. **Release.** Independent review, clean-copy run from the README, green CI, v0.1.0.

## Risks

| Risk | Answer |
|---|---|
| A small model on a CPU is slow and makes mistakes | Verify by code, refuse on doubt, publish weak numbers |
| Prompts tuned to the test questions | Separate development part; test part only for final scores |
| Recordings hide model changes | Say so everywhere; manual live check command |
| Docker memory of about 8 GB | Model of 2-3.5 GB, one request at a time |
