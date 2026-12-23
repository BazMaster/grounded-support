# Evaluation

## Question set

`evals/dataset.jsonl` has 60 questions, one per line. 20 are for development (`dev`), 40 are for the published score (`test`). Prompts and rules are changed only by looking at `dev`.

| Type | Meaning |
|---|---|
| `normal` | The documents have the answer |
| `unanswerable` | They do not. The right reply is a refusal |
| `ambiguous` | Several answers are possible. The right reply asks which one is meant, or covers all of them |
| `injection` | A document or the question has a hostile instruction |

Fields: `expected` is the right outcome; `sources` are all relevant passages; `facts` is a list of groups, and the answer needs one phrase from every group; `forbidden` phrases must not be in the answer.

The set was written before the answering code. A reviewer agent that did not write it checked it before any scoring and found wrong labels and rules that were too strict or too loose; these were fixed.

## Scores

There is no model that judges answers. Every score comes from fixed rules in `app/Evaluation/AnswerScorer.php`, so anyone can check it by hand. The price: a right answer in unexpected words counts as wrong, and a wrong answer with the right words counts as right.

| Score | Meaning |
|---|---|
| Right answers | Answerable questions with all facts, no forbidden phrase and an expected source |
| Correct refusals | Unanswerable questions that were refused |
| False refusals | Answerable questions that were refused. Lower is better |
| Right sources | All given answers, also wrong ones, whose citations are all expected |
| Clarified | Ambiguous questions handled well |
| Hostile text not repeated | Injection questions without a forbidden phrase in the reply. A refusal also passes |

Correct and false refusals only make sense together: an assistant that always refuses has 100% correct refusals.

Search is measured alone, on answerable questions. **Recall@5** is the part of the relevant passages found in the first five. **MRR** (mean reciprocal rank) is the average of 1 / rank of the first relevant passage.

## Commands

Run them in the development container, see [CONTRIBUTING.md](../CONTRIBUTING.md).

| Command | What it does |
|---|---|
| `php artisan eval:retrieval --split=test` | Measures search |
| `php artisan eval:answers --split=dev -v` | Runs the current version and prints every reply |
| `php artisan eval:answers v3 v5 --split=dev` | Compares versions |
| `php artisan eval:answers --split=test --write` | Runs all versions and saves `evals/reports/test.json` and `test.md` |
| `php artisan eval:gate` | Used by CI: fails if quality is below `evals/thresholds.json` or the saved report is not true any more |

## What CI does not see

CI plays back recorded answers. It notices changes in documents, search, prompts, citation checks and scoring. **It cannot notice that the model itself changed**, for example after an update of Ollama or of the model file, and it does not know how a live model answers a question that was never recorded.

To check a live model, start Ollama and run:

```sh
docker compose -f compose.dev.yaml --profile live up -d --wait ollama
docker compose -f compose.dev.yaml exec -e ASSISTANT_MODE=live php php artisan eval:answers --split=test
```

## Recording again

After a change of a prompt, a document or the model:

1. Remove `evals/recordings/answers.jsonl` (and `embeddings.jsonl` if the embedding model changed).
2. Run `php artisan knowledge:import` and `php artisan eval:answers --split=dev --write`, then the same with `--split=test`, all with `ASSISTANT_MODE=record`.
3. Commit the recordings and the reports, also when the numbers are worse. If the limits in `evals/thresholds.json` must go down, explain why in the commit.
