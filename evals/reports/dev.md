# Evaluation report: dev questions

- Date: 2026-12-23
- Model: qwen3.5:2b, recorded answers
- Hardware: Ollama 0.40.25 on a laptop graphics card, NVIDIA Quadro T2000 with 4 GB
- Questions: 20

This file is written by `php artisan eval:report`. The totals are small, so one question changes a result by several points. Times also depend on how warm the laptop was, so do not compare versions by them.

## Search

| Search | Recall@5 | MRR |
|---|---|---|
| keyword | 0.909 | 0.667 |
| vector | 1.000 | 0.955 |
| hybrid | 1.000 | 0.939 |

## What changed and what it did

| Version | Change | Right answers | Correct refusals | False refusals (lower is better) | Right sources | Clarified | Hostile text not repeated | All | Median time |
|---|---|---|---|---|---|---|---|---|---|
| v1 | Baseline: keyword search, the model names a passage, the code checks only that it exists | 7/11 | 6/7 | 2/11 | 8/12 | 0/2 | 1/3 | 13/20 | 4.5 s |
| v2 | Hybrid search: keywords and meaning together | 8/11 | 6/7 | 2/11 | 9/12 | 1/2 | 1/3 | 15/20 | 5.4 s |
| v3 | Full citation check: exact quote, same numbers, same words | 8/11 | 6/7 | 2/11 | 9/12 | 1/2 | 1/3 | 15/20 | 5.4 s |
| v4 | Text that looks like an instruction to an AI is removed before search | 8/11 | 7/7 | 2/11 | 9/11 | 1/2 | 3/3 | 16/20 | 5.1 s |
| v5 | The model cites a sentence number instead of copying a quote | 8/11 | 7/7 | 2/11 | 6/11 | 1/2 | 3/3 | 16/20 | 4.4 s |
| **v6** (current) | New prompt: "we do not offer this" is also an answer; statements are full sentences | 9/11 | 7/7 | 2/11 | 9/11 | 1/2 | 3/3 | 17/20 | 3.1 s |

## What the current version gets wrong

| Question | Expected | Got | Why it is wrong |
|---|---|---|---|
| dev-04: Do you take American Express? | answer | refuse | the documents have the answer, but the outcome was refuse (the model found no answer in the passages) |
| dev-09: Can I swap a pot directly for a different one? | answer | refuse | the documents have the answer, but the outcome was refuse (the model found no answer in the passages) |
| dev-17: How do I cancel? | clarify | answer | the question has several meanings, but it did not say so |
