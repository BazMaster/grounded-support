# Progress

## Done and verified

- Release 0.1.0: assistant, search, citation check, refusal, handoff, MCP server, interface, quality reports.
- Release 0.2.0: fewer false refusals, `handoffs:list --date`. On 60 new questions 43 are right (0.1.0: 35), false refusals 6 of 39 (0.1.0: 13), see `evals/reports/holdout.md`.
- The 60 older answers of v6 were recorded again on a processor and are the same, word for word, as the ones from the graphics card.
- Two independent reviews: no serious finding is open.
- Main scenario checked in a real browser on the demo. Live mode checked in Docker on a CPU with two new questions: 24 and 14 seconds. One answer was right, one had a real source that did not fully fit the question.
- Clean start by the README, done by an agent that did not know the project.
- Imports warn about files without second level headings and split long unheaded text into overview passages. PHP tests, style, static analysis, import and the recorded quality gate passed with PHP 8.4 and PostgreSQL 18 with pgvector.

## Not verified

- The paid provider with the real API.
- Answers graded by a person.
- A first model download on a slow connection.

## Next step

- [ROADMAP.md](ROADMAP.md), section Next.
