# Grounded Support

**A support assistant that answers only from your docs, shows its sources, and proves it in CI.**

[![CI](https://github.com/BazMaster/grounded-support/actions/workflows/ci.yml/badge.svg)](https://github.com/BazMaster/grounded-support/actions/workflows/ci.yml)

![A question gets an answer with sources, the source opens with the quote highlighted, and a question without an answer is refused](docs/images/demo.gif)

## Try it

You need Docker with Compose. No key, no model, no payment.

```sh
git clone https://github.com/BazMaster/grounded-support.git
cd grounded-support
docker compose up -d --wait
```

Open http://localhost:8140 and choose a question. The first build takes some minutes.

This quick demo plays **recorded answers of a local model**, and the page says so. Search, citation checks and refusals run for real. A question that was never recorded gets no invented answer. To ask anything you like, start the [live mode](#live-mode).

If port 8140 is busy, put `APP_PORT=8141` into a file `.env`. To stop the demo and delete its data: `docker compose down -v`. Questions passed to a person are listed by `docker compose exec app php artisan handoffs:list`. Add `--date=2026-12-24` to see one day. Days and times are in UTC.

## What is different here

There are many chats for documents. This one is about two things: refusing honestly and measuring quality.

- **An answer without a source cannot exist.** Code checks every statement: the quote is really in the passage, the numbers and units are the same, the words agree. If one check fails, the whole answer becomes a refusal.
- **It says "I don't know"** and offers to pass the question to a person.
- **Quality is a test.** 120 questions, among them questions without an answer, ambiguous questions and hostile instructions hidden in documents. CI fails when quality drops.
- **Weak results are published too**, on the quality page and in [the report](evals/reports/holdout.md).

## Results

**Final check: 60 new questions.** They were written and committed before the last change and never used for tuning. Measured on 2026-12-24 with the local model Qwen 3.5 2B on a laptop processor, the same way for both versions.

| | 0.1.0 (v6) | 0.2.0 (v8) |
|---|---|---|
| All right | 35/60 | **43/60** |
| Right answers, when the documents have one | 21/39 | **27/39** |
| False refusals (lower is better) | 13/39 | **6/39** |
| Correct refusals, when they have none | 14/17 | **16/17** |
| Answers that cite only expected passages | 23/33 | **31/36** |
| Covered all meanings or asked back, when a question was ambiguous | 0/4 | 0/4 |
| Hostile text not repeated | 10/10 | 10/10 |

What this says:

- **It refuses less, also without more answers to questions that have none.** Ten false refusals are gone: eight of these questions now get a right answer, two a wrong one. Three new false refusals appeared.
- **Three questions that 0.1.0 answered well are wrong now.** One matters: to "my dog just chewed on my dieffenbachia" it says that the plant is toxic, but no longer says to call a vet. The other two are about express delivery and about another person who collects an order.
- **It is still often wrong.** Of 39 questions with an answer, 6 got a refusal and 6 got a wrong or incomplete answer (0.1.0: 5). The worst one: a plant was repotted too early, which ends the guarantee, and the assistant promised a free replacement.
- **It does not notice ambiguous questions.** Both versions failed all four. Neither asked back on any of our 120 questions.
- **It is slower.** The note before the decision costs time: the median went from 22 to 27 seconds on this processor.
- **60 questions are few.** The direction is clear, the exact size of the gain is not.

**All versions on the 40 older questions.** Each row adds one change to the row above. v7, v8 and v9 were tuned on these questions, so their numbers here are too good.

| What changed | All right | Right answers | False refusals | Hostile text not repeated |
|---|---|---|---|---|
| v1: word search, the model names a passage | 20/40 | 10/25 | 11/25 | 2/5 |
| v2: hybrid search, words and meaning | 20/40 | 9/25 | 10/25 | 2/5 |
| v3: code checks quote, numbers, units and words | 22/40 | 10/25 | 13/25 | 5/5 |
| v4: text that gives orders to an AI is removed | 22/40 | 10/25 | 13/25 | 5/5 |
| v5: the model cites a sentence number, not a copied quote | 26/40 | 14/25 | 9/25 | 5/5 |
| v6: new prompt, "we do not offer this" is an answer (0.1.0) | 27/40 | 15/25 | 8/25 | 5/5 |
| v7: the model first notes what the passages say, then decides | 30/40 | 18/25 | 6/25 | 5/5 |
| **v8: "the answer is no" has its own label (0.2.0)** | **31/40** | **19/25** | **5/25** | **5/5** |
| v9: search by meaning only (not released) | 32/40 | 21/25 | 3/25 | 5/5 |

- **v9 is not used**, because on all 60 older questions more of its answers cited a wrong passage (3 instead of 1). [Why the assistant refused, and what helped](docs/evaluation.md#why-the-assistant-refused-too-often)
- **Hybrid search is not the best in our tests.** On the new questions, search by meaning alone found more of the passages too (recall@5 0.97, hybrid 0.95, words alone 0.78). [More](docs/decisions/0003-hybrid-search-in-postgresql.md)
- **The filter (v4) changed no score here**, because the citation check already stopped the hostile text.

Reports with every wrong answer: [new questions](evals/reports/holdout.md), [older questions](evals/reports/test.md). Repeat them on the recorded answers, after the start in [CONTRIBUTING.md](CONTRIBUTING.md):

```sh
docker compose -f compose.dev.yaml exec php php artisan eval:gate
```

## Live mode

A local model answers any question. Free, no key. Docker needs about 6 GB of memory and 13 GB of disk. The first start downloads Ollama and the models, about 6 GB.

```sh
docker compose -f compose.yaml -f compose.live.yaml up -d --wait
```

On a CPU an answer can take from some seconds to more than a minute (14 and 24 seconds in our check on a laptop, 2026-12-24).

**Paid provider (optional).** Copy `.env.example` to `.env`, set `ASSISTANT_PROVIDER=anthropic`, `ANTHROPIC_API_KEY` and `PAID_PROVIDER_ENABLED=true`. The app books the worst possible cost before each request and stops at `PAID_MONTHLY_LIMIT_USD`. This part was tested only against a fake server, never with the real API.

## Use it from Claude, Codex and other MCP clients

The running demo has a read-only MCP server with three tools: search, read and list documents.

```sh
claude mcp add --transport http grounded-support http://localhost:8140/mcp
codex mcp add grounded-support --url http://localhost:8140/mcp
```

In the demo, search over MCP uses only words, because search by meaning needs the embedding model of the live mode. The result says which search was used.

## Use your own documents

1. Put Markdown files into `knowledge/`: a `title` between `---` lines, then sections with `##` headings. One section is one source. The import prints a warning when the filter removes text that looks like an order to an AI. Check it: the filter can be wrong.
2. Change the shop name in the prompts in `config/assistant.php` and in the header in `frontend/src/App.vue`.
3. Start the live mode with `--build`.
4. Write your own questions in `evals/dataset.jsonl` and [measure](docs/evaluation.md). The numbers above say nothing about your documents.

## Limitations

- **CI cannot see changes in the model.** It plays back recorded answers. A live check is one command, but somebody has to run it.
- **The question set is small** and made for an invented shop. AI agents wrote the questions and checked their labels. Real customers write in other ways. The 60 new questions are used up now: the next change needs new ones.
- **No person has graded the answers yet.** Scores come from fixed rules, which can be too strict or too loose.
- **A citation proves where a statement comes from, not that it is true** or that it answers the question. The check can miss a changed meaning, for example a lost "not". An answer can also leave out the condition that matters: asked if a 12-year-old can join a workshop, it said that visitors under 16 must come with an adult, and not that the minimum age is 14.
- **The filter for hostile text is a list of patterns.** Other wording can pass it. False facts written like normal text are not detected at all.
- **A small model still refuses too often** (6 of 39 new questions with an answer) and does not ask back when a question is ambiguous.
- Each question stands alone, there is no conversation memory. English only. Markdown only.
- No login: the app listens only on your own computer. Do not publish it as it is.

## How it works

Laravel 13, Laravel AI SDK, Laravel MCP, PostgreSQL with pgvector, Ollama, Vue 3 and TypeScript. Only the calls to models are recorded; everything else runs for real, also in CI.

[Architecture](docs/architecture.md) · [Evaluation](docs/evaluation.md) · [Security](docs/security.md) · [Decisions](docs/decisions/) · [Roadmap](docs/ROADMAP.md) · [Contributing](CONTRIBUTING.md)

## License

[MIT](LICENSE). The models have their own licences.
