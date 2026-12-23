# Roadmap

## 0.2

- Fewer false refusals: 8 of 25 test questions with an answer are refused now.
- Questions where exact names and codes matter, to decide between hybrid search and vectors alone. Vectors alone were better in the first measurement.
- New test questions, because the current ones have been seen.
- Conversation context, so that "and for sale items?" works after a first question.
- Import of HTML and PDF, not only Markdown.
- A page for the person who receives handoffs (now: an artisan command).
- Human grading of a sample of answers, compared with the automatic rules.
- A scheduled live check on a machine with Ollama, to notice model changes.

## 1.0

- Stable format for the question set and reports, so that other projects can use the evaluation alone.
- Several knowledge bases in one installation.
- Documents in more than one language.

## To decide from user feedback

- Is partial answering (keep the verified statements, drop the rest) better than a full refusal?
- Which paid providers are worth testing live?
- Is a re-ranking model worth its extra seconds on a CPU?
