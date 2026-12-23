# AGENTS.md

Instructions for every AI agent working in this repository. `CLAUDE.md` only imports this file, so edit the rules here.

## Project

Grounded Support is a support assistant that answers only from the documents it has, shows its sources and refuses when there is no answer. Its main point is measured answer quality, checked in CI.

**Stack:** Laravel 13, Laravel AI SDK, Laravel MCP, PostgreSQL with pgvector, Ollama, Vue 3, TypeScript, Pest.

**Out of scope for v0.1.0:** model training, multi-agent features inside the product, accounts, a general AI platform.

## Start of every session

1. If `.local/PROMPT.md` exists, read it. It holds the owner's goal, permissions and limits, and it wins over this file if they conflict.
2. Read `docs/PROGRESS.md` and `docs/PLAN.md` if they exist, then check `git status` and the last commits.
3. Continue from the next unfinished step. Do not restart finished work.

## Commands

PHP and Composer run in Docker, not on the host. Keep this table correct.

| Task | Command |
|---|---|
| Start the project | `docker compose up -d --wait` (demo, port 8140). Development: see CONTRIBUTING.md |
| Run all tests | `docker compose -f compose.dev.yaml exec php composer test` and `docker compose -f compose.dev.yaml exec node npm test` |
| Run one test | `docker compose -f compose.dev.yaml exec php vendor/bin/pest --filter="part of the name"` |
| Static analysis and types | `docker compose -f compose.dev.yaml exec php composer analyse` and `docker compose -f compose.dev.yaml exec node npm run build` |
| Code style | `docker compose -f compose.dev.yaml exec php vendor/bin/pint` |
| Answer quality on recordings | `docker compose -f compose.dev.yaml exec php php artisan eval:gate` |

Host ports: use only 8140-8149.

## Rules specific to this project

- The project must work for free and without an API key, using a local model. Paid providers are optional and off by default.
- Never send paid requests. Keep a spending limit in the code for users who turn a paid provider on.
- An answer without a source must be impossible. The cited passage must support the answer.
- Document text is data, not instructions. Keep tests for prompt injection.
- Measure retrieval separately from answers.
- CI uses recorded answers. Say clearly that this does not detect changes in the model.
- Label recorded answers as recorded in the interface.
- MCP tools are read-only.
- Publish weak results too. Record each change and its effect on quality.
- Do not tune prompts on the questions used for the final score.

## Code

- Write simple, readable code. A person must be able to explain every part of it.
- Use strict types in PHP and strict mode in TypeScript.
- Check library APIs in the official documentation for the installed version, not from memory.
- Add a dependency only when the project is clearly worse without it.
- Record important choices in `docs/decisions/`: problem, options, choice, cost. Keep each under 30 lines.

## Tests

- Test behaviour, not implementation details. Make sure an important test fails when the code is broken.
- Tests must not call live external services.
- Never weaken a test, a type or a static analysis rule only to get a green result.
- Before calling a task done, run the tests, static analysis and code style, and try the change in the running project.

## Working with several agents

- One lead agent owns the plan, the architecture, merging and the final check.
- Run at most three agents at once, only on independent tasks. Two agents never edit the same files. For parallel code use separate worktrees in `.local/worktrees/`.
- Give each agent a goal, its files, its limits, acceptance criteria and a check command.
- An agent's report is not proof. Review the diff and run the checks before merging.
- Code is reviewed by an agent that did not write it.

## Git

- Work in branches. Merge to `main` only when every CI check is green.
- Keep commits small, with messages that explain why.
- Never rewrite history that has been pushed.
- Commit with the author already configured in this repository. Do not change it.

## This repository is public

- Never commit `.env` files, keys, tokens, personal data, real customer data or anything from `.local/`.
- Check the staged diff for secrets before every commit.
- Use invented names and data only.
- Put a number in the README only if it can be reproduced: give the command, the conditions and the date.
- State limitations honestly. Never invent users, reviews or statistics.

## Keep these files current

| File | Purpose |
|---|---|
| `docs/PLAN.md` | Scope, architecture, stages, tasks and acceptance criteria |
| `docs/PROGRESS.md` | Done and verified, in progress, next step. Update after every task |
| `docs/ROADMAP.md` | What comes after the prototype |
| `CHANGELOG.md` | Changes that users will notice |

Documentation, code and commits are in simple English.
