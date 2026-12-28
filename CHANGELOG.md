# Changelog

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and versions follow [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Changed

- Knowledge imports warn about files without `##` headings and split long unheaded text into overview passages.

## [0.2.0] - 2026-12-24

Fewer false refusals. On 60 new questions that were not used for tuning, the assistant refused 6 of 39 questions that have an answer (0.1.0: 13), and answered 1 of 17 that have none (0.1.0: 3). Local model Qwen 3.5 2B.

### Added

- 60 new evaluation questions, committed before the change, and a report that compares this release with 0.1.0 on them. The quality page shows it first.
- `GET /api/quality?split=test` gives the history of all versions on the older questions.
- `handoffs:list --date=YYYY-MM-DD` shows the handoffs of one day (UTC). Thanks to Pedro Joaquim ([pedro-joaquim244](https://github.com/pedro-joaquim244)) for this contribution in [#5](https://github.com/BazMaster/grounded-support/pull/5).

### Changed

- The model first notes what the passages say and then decides, and "the answer is no" has its own label. Before, it often took "no" for "there is no answer". Citation checks are the same.
- `GET /api/quality` gives the report on the new questions.
- `evals/thresholds.json` has limits for two parts of the question set. One old limit is lower: ambiguous test questions handled well, from 2 to 1 of 4.
- An answer takes longer: median 27 seconds instead of 22 on a laptop processor.
- `handoffs:list` says that its times are in UTC, and prints a message instead of an empty table.

## [0.1.0] - 2026-12-24

First working prototype.

### Added

- Chat that answers only from Markdown documents. Every statement has a source, which opens with the quote highlighted.
- Citation check in code: quote, numbers, units and words. If one statement fails, the whole answer becomes a refusal.
- Handoff of a question to a person, saved in the database.
- Hybrid search: words and meaning, in PostgreSQL with pgvector.
- Filter for text in documents that tries to give orders to the assistant.
- 60 evaluation questions, reports for each version of the assistant, a quality page, and a CI gate on recorded answers.
- Demo without a model or a key, and a live mode with a local model in Ollama.
- Optional paid provider, off by default, with a monthly spending limit. Tested only against a fake server.
- Read-only MCP server with three tools.

[Unreleased]: https://github.com/BazMaster/grounded-support/compare/v0.2.0...HEAD
[0.2.0]: https://github.com/BazMaster/grounded-support/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/BazMaster/grounded-support/releases/tag/v0.1.0
