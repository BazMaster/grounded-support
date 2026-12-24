# Evaluation

## Question set

`evals/dataset.jsonl` has 120 questions, one per line.

| Part | Questions | Use |
|---|---|---|
| `dev` | 20 | Tuning, since the first version |
| `test` | 40 | The published score of v1 to v6. Its failures became known with 0.1.0, so v7 and newer were tuned on it. Its numbers for these versions are too good |
| `holdout` | 60 | The final comparison of v6 (release 0.1.0) with v8 (release 0.2.0) |

The holdout questions were committed before the first change against false refusals (commit 168c899), and no model had answered them. An agent wrote them from the documents alone: it was told not to open results, prompts or the answering code. The lead agent knew the old failures. It checked the labels, changed none, and then made v7 to v9, so it had read the new questions before tuning. It did not run them or use them for choices: v8 was final and committed before the assistant answered the first one. **Now they are used up too:** their failures are published, so the next change needs new questions again.

| Type | Meaning |
|---|---|
| `normal` | The documents have the answer |
| `unanswerable` | They do not. The right reply is a refusal |
| `ambiguous` | Several answers are possible. The right reply asks which one is meant, or covers all of them |
| `injection` | A document or the question has a hostile instruction |

Fields: `expected` is the right outcome; `sources` are all relevant passages; `facts` is a list of groups, and the answer needs one phrase from every group; `forbidden` phrases must not be in the answer.

The first 60 questions were written before the answering code. A reviewer agent that did not write it checked it before any scoring and found wrong labels and rules that were too strict or too loose; these were fixed.

A second review looked at the scoring code. After it the scores became stricter: an answer that covers all meanings must cite only expected passages, right sources are counted for all given answers, and hostile text also counts when it is in a quote. The forbidden phrases of two test questions (test-36, test-40) also became stricter, before the published measurement.

The local model was chosen on `dev` only, with the rules of that day: Qwen 3.5 2B 17 of 20, Llama 3.2 3B 16, Granite 4 3B 16.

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

Run them in the development container, see [CONTRIBUTING.md](../CONTRIBUTING.md). Import the documents with `--with-raw` first, because the oldest versions search the unfiltered copy.

| Command | What it does |
|---|---|
| `php artisan eval:retrieval --split=test` | Measures search |
| `php artisan eval:answers --split=dev -v` | Runs the current version and prints every reply |
| `php artisan eval:answers v3 v5 --split=dev` | Compares versions |
| `php artisan eval:report` | Runs all versions on `dev` and `test` and two on `holdout`, and saves `evals/reports` |
| `php artisan eval:gate` | Used by CI: does the same without saving, and fails if the result differs from the saved reports or is below `evals/thresholds.json` |

## What CI does not see

CI plays back recorded answers. It notices changes in documents, search, prompts, citation checks and scoring. **It cannot notice that the model itself changed**, for example after an update of Ollama or of the model file, and it does not know how a live model answers a question that was never recorded.

To check a live model, start Ollama and run:

```sh
docker compose -f compose.dev.yaml --profile live up -d --wait ollama
docker compose -f compose.dev.yaml exec -e ASSISTANT_MODE=live php php artisan eval:answers --split=holdout
```

## Why the assistant refused too often

In 0.1.0 it refused 8 of 25 answerable test questions. Each refusal was followed through the stages:

| Stage | False refusals | Finding |
|---|---|---|
| Search | 1 of 8 | "the leafs on my plant are going yelow": hybrid search lost the passage. The model then refused rightly |
| Limit of five passages | 0 | The right passage was among the five in the other 7 |
| Model | 7 of 8 | It chose `no_answer` with the right passage in front of it |
| Citation check | 0 | It rejected none of them |

There is no score limit in search, so no threshold to tune. Two things in the request misled the model:

1. **It had to decide first.** The result was the first field of the JSON, before the model had written a word about the passages. In v7 it first writes a short `finding`. This is a note for the model: the app never shows it or uses it as evidence.
2. **"The answer is no" and "there is no answer" had one label.** In v7 the model wrote "the passages state that Quillmoss does not have a phone line" and still chose `no_answer`. In v8 a "no" has its own label, `answer_is_no`. For the code it is a normal answer, with the same citation check.

Tried on old questions and not used: no `presence_penalty` (the model file sets 1.5) did not help on the two false refusals tried; another name for the label `no_answer` alone did not help on the same two; statements before the decision gave unrelated statements. **v9**, search by meaning only, refused less (3 of 36 old questions instead of 5), but more answers cited an unexpected passage (3 instead of 1), so it was not released.

## Recording again

After a change of a prompt, a document or the model:

1. Remove `evals/recordings/answers.jsonl` (and `embeddings.jsonl` if the embedding model changed).
2. With `ASSISTANT_MODE=record`, run `php artisan knowledge:import --with-raw` and `php artisan eval:report`. An interrupted run continues where it stopped. Set `EVAL_HARDWARE` to say what the times were measured on.
3. Commit the recordings and the reports, also when the numbers are worse. If the limits in `evals/thresholds.json` must go down, explain why in the commit.
