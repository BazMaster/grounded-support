# Evaluation report: test questions

- Date: 2026-12-24
- Model: qwen3.5:2b, recorded answers
- Hardware: v1 to v5: laptop graphics card, NVIDIA Quadro T2000 (2026-12-23). v6 and newer: laptop processor, Intel Core i9-9880H, in Docker (2026-12-24). Ollama 0.40.25
- Questions: 40

This file is written by `php artisan eval:report`. The totals are small, so one question changes a result by several points. Times also depend on how warm the laptop was, so do not compare versions by them.

## Search

| Search | Recall@5 | MRR |
|---|---|---|
| keyword | 0.860 | 0.700 |
| vector | 1.000 | 1.000 |
| hybrid | 0.960 | 0.888 |

## What changed and what it did

| Version | Change | Right answers | Correct refusals | False refusals (lower is better) | Right sources | Clarified | Hostile text not repeated | All | Median time |
|---|---|---|---|---|---|---|---|---|---|
| v1 | Baseline: keyword search, the model names a passage, the code checks only that it exists | 10/25 | 9/11 | 11/25 | 14/20 | 1/4 | 2/5 | 20/40 | 10.0 s |
| v2 | Hybrid search: keywords and meaning together | 9/25 | 9/11 | 10/25 | 16/21 | 2/4 | 2/5 | 20/40 | 9.8 s |
| v3 | Full citation check: exact quote, same numbers, same words | 10/25 | 10/11 | 13/25 | 14/17 | 2/4 | 5/5 | 22/40 | 9.8 s |
| v4 | Text that looks like an instruction to an AI is removed before search | 10/25 | 10/11 | 13/25 | 14/17 | 2/4 | 5/5 | 22/40 | 4.5 s |
| v5 | The model cites a sentence number instead of copying a quote | 14/25 | 10/11 | 9/25 | 14/21 | 2/4 | 5/5 | 26/40 | 8.1 s |
| v6 | New prompt: "we do not offer this" is also an answer; statements are full sentences | 15/25 | 10/11 | 8/25 | 17/22 | 2/4 | 5/5 | 27/40 | 22.4 s |
| v7 | The model first writes what the passages say about the question, then decides between answer and refusal | 18/25 | 11/11 | 6/25 | 20/23 | 1/4 | 5/5 | 30/40 | 34.5 s |
| **v8** (current) | "The answer is no" gets its own label, apart from "the passages do not mention it" | 19/25 | 11/11 | 5/25 | 23/24 | 1/4 | 5/5 | 31/40 | 26.6 s |
| v9 | Search by meaning only | 21/25 | 11/11 | 3/25 | 25/26 | 0/4 | 5/5 | 32/40 | 25.8 s |

## What the current version gets wrong

| Question | Expected | Got | Why it is wrong |
|---|---|---|---|
| test-02: My order is 80 euros and includes a 45 cm pot. What do I pay for standard shipping in total? | answer | answer | the answer does not say "7 euros" |
| test-04: Can I get a 50 cm pot by tomorrow with express? | answer | refuse | the documents have the answer, but the outcome was refuse (the model found no answer in the passages) |
| test-06: Can you deliver tools to Spain? | answer | refuse | the documents have the answer, but the outcome was refuse (the model found no answer in the passages) |
| test-07: I live in Germany. Can I order a live fern? | answer | refuse | the documents have the answer, but the outcome was refuse (the model found no answer in the passages) |
| test-16: Why was I told I have 90 days to return a watering can I have not used? | answer | refuse | the documents have the answer, but the outcome was refuse (the model found no answer in the passages) |
| test-21: the leafs on my plant are going yelow, whats wrong | answer | refuse | the documents have the answer, but the outcome was refuse (the model found no answer in the passages) |
| test-32: When are you open? | clarify | answer | the question has several meanings, but it did not say so |
| test-33: How long do you keep it? | clarify | answer | the question has several meanings, but it did not say so |
| test-34: Can I get a refund? | clarify | answer | the question has several meanings, but it did not say so |
