# Contributing

Thank you for your help. You need only Docker.

## Start

```sh
docker compose -f compose.dev.yaml up -d --build --wait
docker compose -f compose.dev.yaml exec php composer install
docker compose -f compose.dev.yaml exec php php artisan migrate
docker compose -f compose.dev.yaml exec php php artisan knowledge:import --with-raw
docker compose -f compose.dev.yaml exec node npm ci
docker compose -f compose.dev.yaml exec node npm run dev
```

The interface is on http://localhost:8142 and the API on http://localhost:8141.

## Check your change

```sh
docker compose -f compose.dev.yaml exec php composer check          # style, static analysis, tests
docker compose -f compose.dev.yaml exec php php artisan eval:gate   # answer quality on recordings
docker compose -f compose.dev.yaml exec node npm run build
docker compose -f compose.dev.yaml exec node npm test
```

`vendor/bin/pint` in the `php` container fixes the code style.

## Rules

- One change per pull request, with a message that says why.
- A bug fix needs a test that fails without the fix.
- If you change a prompt, a document or a rule for citations, record and measure again: [docs/evaluation.md](docs/evaluation.md). Show the numbers before and after, also when they are worse.
- Do not look at the `test` questions while you work on a prompt. Use `dev`.
- Use only invented names and data. Never commit keys.
- Simple English in code and documentation.
