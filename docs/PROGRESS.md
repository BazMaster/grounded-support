# Progress

## Done and verified

- Release 0.1.0: assistant, search, citation check, refusal, handoff, MCP server, interface, quality reports.
- All versions measured with recorded answers of Qwen 3.5 2B: 27 of 40 test questions right, see `evals/reports/test.md`.
- Two independent reviews: no serious finding is open.
- Main scenario checked in a real browser on the demo. Live mode checked in Docker on a CPU with two new questions: 24 and 14 seconds. One answer was right, one had a real source that did not fully fit the question.
- Clean start by the README, done by an agent that did not know the project.

## Not verified

- The paid provider with the real API.
- Answers graded by a person.
- A first model download on a slow connection.

## Next step

- [ROADMAP.md](ROADMAP.md), version 0.2.
