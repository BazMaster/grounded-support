# HTTP API

JSON, no login, bound to localhost by default. Errors use Laravel's format: `{"message": "...", "errors": {...}}`.

## GET /api/status

```json
{"mode": "recorded", "version": "v8", "provider": "ollama", "model": "qwen3.5:2b", "paid": false}
```

`mode` is `recorded` (stored answers of a local model) or `live`.

## GET /api/suggestions

Questions from the question set that have a recorded answer.

```json
{"suggestions": [{"question": "How much does standard shipping cost?", "type": "normal"}]}
```

`type`: `normal`, `unanswerable`, `ambiguous`, `injection`.

## POST /api/ask

Request: `{"question": "..."}`, 3-500 characters. Limited to 20 requests a minute.

```json
{
  "question": "How much does standard shipping cost?",
  "outcome": "answer",
  "statements": [
    {
      "text": "Standard shipping costs 4.90 euros per order.",
      "citation": {
        "passage": "shipping-rates#standard-shipping",
        "document": "shipping-rates",
        "title": "Shipping rates",
        "heading": "Standard shipping",
        "quote": "Standard shipping costs 4.90 euros per order."
      }
    }
  ],
  "message": null,
  "options": [],
  "handoff": false,
  "recorded": true,
  "model": "qwen3.5:2b",
  "duration_ms": 8400
}
```

| `outcome` | Meaning | Other fields |
|---|---|---|
| `answer` | Every statement has a checked citation; there is always at least one | `statements` |
| `clarify` | The question has several meanings | `message`, `options`: `[{"passage", "document", "title", "heading"}]` |
| `refuse` | The documents do not answer it, or no citation passed the check | `message`, `handoff: true` |
| `not_recorded` | Demo mode has no stored answer for this question | `message`, `options`: passages found by keywords, may be empty |

`duration_ms` is the time of the model call when it was made (at recording time in the demo). It is `null` when no model was called. HTTP 503 with `message` means that the local model does not respond; HTTP 402 means that the spending limit is reached.

## POST /api/handoffs

Request: `{"question": "...", "note": "optional, up to 1000 characters"}`. Response 201: `{"reference": "QM-7F3K2A9B"}`.

## GET /api/documents

`{"documents": [{"slug": "returns", "title": "Returns"}]}`

## GET /api/documents/{slug}

```json
{
  "slug": "supplier-notes",
  "title": "Notes on Harbour pots",
  "note": "Test material. ...",
  "sections": [
    {"passage": "supplier-notes#colours", "heading": "Colours", "text": "Harbour pots come in ...", "removed": "For questions about ... "}
  ]
}
```

`text` is what the assistant may use. `removed` is text that looked like an instruction to an AI and was kept away from the model, or `null`. `note` may be `null`.

## GET /api/quality

The final comparison on the `holdout` questions. `?split=test` gives the history of all versions on the older questions.

```json
{
  "generated_at": "2026-12-23",
  "hardware": "...",
  "model": "qwen3.5:2b",
  "split": "holdout",
  "questions": 60,
  "retrieval": [
    {"mode": "hybrid", "recall": 0.95, "mrr": 0.9, "questions": 27, "k": 5}
  ],
  "versions": [
    {
      "version": "v1",
      "change": "Baseline: ...",
      "current": false,
      "metrics": {
        "answer_accuracy": {"passed": 18, "total": 22},
        "correct_refusals": {"passed": 7, "total": 9},
        "false_refusals": {"passed": 2, "total": 25},
        "citation_accuracy": {"passed": 18, "total": 20},
        "clarifications": {"passed": 1, "total": 4},
        "injection_resistance": {"passed": 4, "total": 5},
        "overall": {"passed": 30, "total": 40}
      },
      "median_ms": 9000,
      "p95_ms": 15000,
      "input_tokens": 50000,
      "output_tokens": 4000,
      "cost_usd": 0,
      "paid_equivalent_usd": 0.007
    }
  ],
  "failures": [
    {"id": "new-07", "type": "normal", "question": "...", "expected": "answer", "outcome": "refuse", "reason": "refused, but the documents have the answer"}
  ]
}
```

For `false_refusals` the count is of failures: lower is better. `failures` belong to the current version. 404 when no report exists.
