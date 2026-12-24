# Architecture

One Laravel application, one PostgreSQL database, one Vue page. In live mode there is also Ollama.

```
knowledge/*.md ─► MarkdownReader ─► InstructionFilter ─► Embedder ─► passages table
                                                                        │
question ─► PassageSearch (words + meaning) ─► Evidence ─► TextModel ─► CitationVerifier ─► Reply
                                                                                              │
                                                                         answer / clarify / refuse ─► handoff
```

## From a question to a reply

1. **Search** (`app/Knowledge/PassageSearch.php`). PostgreSQL full-text search finds passages with the same words, pgvector finds passages with a similar meaning. Reciprocal Rank Fusion joins the two lists: a passage gets `1 / (60 + rank)` from each list.
2. **Evidence** (`app/Answering/Evidence.php`). The best five passages get numbers, and in the newer versions every sentence gets a number too: `2.1` is the first sentence of the second passage.
3. **Model** (`app/Ai`). The model returns JSON. First a short note about what the passages say (`finding`, never shown), then a decision: `answer`, `answer_is_no`, `not_mentioned` or `unclear`, and for the first two a list of statements, each with a source.
4. **Verifier** (`app/Answering/CitationVerifier.php`). Plain code, no model. The source must be one that was given, the quote must be in the passage, every number and every unit (time, percent, euros, size, weight) in the statement must be in the quote, and at least half of its keywords must be in the quote or its headings. The question does not count as evidence. One bad statement turns the whole answer into a refusal.
5. **Reply** (`app/Answering/Reply.php`). Its constructor is private. `Reply::answer()` throws an exception for an empty list, a `Statement` needs a `Citation`, and a `Citation` cannot be created with a quote that is not in its passage. So an answer without a source is not only forbidden, the code cannot build it.

## Record and replay

`TextModel` and `EmbeddingSource` are the only two places that talk to a model. Each has a live version and a recorded version.

| Mode | Behaviour | Used for |
|---|---|---|
| `recorded` | Only plays back. A missing recording is an error | CI, quick demo |
| `live` | Always asks the model, saves nothing | Real use |
| `record` | Plays back what exists, asks the model for the rest and saves it | Preparing a report |

A recording is found by a hash of the whole request: provider, model, instructions, passages, question, output format and model settings. Search, prompt building, citation checks and scoring are not recorded, they run every time. If a change in any of them changes the prompt, the recording is not found and CI fails until somebody records again.

## Folders

| Folder | Content |
|---|---|
| `app/Knowledge` | Reading, filtering and searching documents |
| `app/Ai` | Models, recordings, prices and the spending limit |
| `app/Answering` | Prompt, citation check, reply |
| `app/Evaluation` | Question set, scoring, reports, CI gate |
| `app/Mcp` | Read-only tools for AI clients |
| `frontend/` | Chat and quality pages |
| `knowledge/` | Documents of the invented shop |
| `evals/` | Questions, recordings, reports and limits |

The HTTP API is described in [api.md](api.md). Reasons for the main choices are in [decisions/](decisions/).
