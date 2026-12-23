# Changelog

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and versions follow [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [0.1.0] - 2026-12-23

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

[Unreleased]: https://github.com/BazMaster/grounded-support/compare/v0.1.0...HEAD
[0.1.0]: https://github.com/BazMaster/grounded-support/releases/tag/v0.1.0
