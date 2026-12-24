# 3. Hybrid search inside PostgreSQL

**Problem.** Customers use other words than the documents, but exact words (names, codes) matter too.

**Options.** A separate vector database; only vectors; only full-text search; both in PostgreSQL.

**Choice.** Both in PostgreSQL, joined with Reciprocal Rank Fusion. One database to run and no scores to balance. There is no vector index: with fewer than 100 passages an exact scan is fast and always right.

**Cost.** On our small set of documents hybrid search is not better than vectors alone (see the report). We keep it because exact names and codes are where vectors are known to be weak, but our questions do not prove that yet.

**Update, 0.2.0.** Vectors alone were better again at finding passages, on all three parts of the question set. With the current prompt they gave fewer false refusals but more answers with an unexpected source (v9), so hybrid stays for now.
