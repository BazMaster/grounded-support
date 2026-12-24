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
- **Quality is a test.** 60 questions, among them questions without an answer, ambiguous questions and hostile instructions hidden in documents. CI fails when quality drops.
- **Weak results are published too**, on the quality page and in [the report](evals/reports/test.md).

## Results

40 test questions, measured on 2026-12-23 with the local model Qwen 3.5 2B. Each row adds one change to the row above.

| What changed | All right | Right answers | False refusals | Hostile text not repeated |
|---|---|---|---|---|
| v1: word search, the model names a passage | 20/40 | 10/25 | 11/25 | 2/5 |
| v2: hybrid search, words and meaning | 20/40 | 9/25 | 10/25 | 2/5 |
| v3: code checks quote, numbers, units and words | 22/40 | 10/25 | 13/25 | 5/5 |
| v4: text that gives orders to an AI is removed | 22/40 | 10/25 | 13/25 | 5/5 |
| v5: the model cites a sentence number, not a copied quote | 26/40 | 14/25 | 9/25 | 5/5 |
| **v6: new prompt, "we do not offer this" is an answer** | **27/40** | **15/25** | **8/25** | **5/5** |

What this says:

- **The assistant is careful, not clever.** It refused 10 of 11 questions that need a refusal, but also 8 of 25 that have an answer.
- **One question without an answer still got one** ("Can I bring my dog to the garden centre?"). The quote was real, but it did not answer the question.
- **Hybrid search was not the best.** Search by meaning alone found every passage (recall@5 1.00), hybrid 0.96, words alone 0.86. The current version still uses hybrid, because it was chosen before this test. [More](docs/decisions/0003-hybrid-search-in-postgresql.md)
- **The filter (v4) changed no score here**, because the citation check already stopped the hostile text.

[Full report](evals/reports/test.md) with every wrong answer. Repeat it on the recorded answers, after the start in [CONTRIBUTING.md](CONTRIBUTING.md):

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
- **The question set is small** (40 test questions) and was written together with the documents. One question is 2.5 points. Real customers write in other ways.
- **No person has graded the answers yet.** Scores come from fixed rules, which can be too strict or too loose.
- **A citation proves where a statement comes from, not that it is true** or that it answers the question. The check can miss a changed meaning, for example a lost "not". An answer can also leave out a condition: to one test question it said that shipping is free and did not mention the extra price of a large pot.
- **The filter for hostile text is a list of patterns.** Other wording can pass it. False facts written like normal text are not detected at all.
- **A small model refuses too often** and rarely notices that a question is ambiguous.
- Each question stands alone, there is no conversation memory. English only. Markdown only.
- No login: the app listens only on your own computer. Do not publish it as it is.

## How it works

Laravel 13, Laravel AI SDK, Laravel MCP, PostgreSQL with pgvector, Ollama, Vue 3 and TypeScript. Only the calls to models are recorded; everything else runs for real, also in CI.

[Architecture](docs/architecture.md) · [Evaluation](docs/evaluation.md) · [Security](docs/security.md) · [Decisions](docs/decisions/) · [Roadmap](docs/ROADMAP.md) · [Contributing](CONTRIBUTING.md)

## License

[MIT](LICENSE). The models have their own licences.
