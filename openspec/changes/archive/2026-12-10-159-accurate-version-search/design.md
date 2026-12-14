# Design

## Context

See proposal.md for the motivation. `PgVectorDocumentationSearcher` calls the symfony/ai
Postgres store, which runs `SELECT ... WHERE <filters> ORDER BY embedding <=> :embedding
LIMIT n`. On the full table the planner answers it with the HNSW index
`ai_documentation_embedding_idx`, which yields its `hnsw.ef_search` (40) nearest
candidates across every version; the version and component filters are applied to those
40 only. The btree `ai_documentation_version_idx` on `metadata->>'version'` exists since
the table was created.

Measured on the local index (4,869 chunks of 8.1, 5,432 of 8.2), for "MapRequestPayload
validation failed status code 422" in 8.1:

| Plan | `controller.rst` (0.4076) in the top 5 | Execution |
|---|---|---|
| HNSW, `ef_search` 40 | no | 1.5 ms |
| HNSW, `ef_search` 40, `iterative_scan = strict_order` | no | 1.5 ms |
| HNSW, `ef_search` 80 | no | 2.0 ms |
| HNSW, `ef_search` 100 | yes | 2.4 ms |
| Version btree, then exact sort | yes | 29 ms |

## Goals / Non-Goals

**Goals:**

- The ranks of a search depend only on the chunks its filters keep.
- No setting to tune again when a version is added.

**Non-Goals:**

- Changing the searcher, the store or the port.
- A search faster than the embedding of the question, which Ollama computes first.

## Decisions

### Drop the HNSW index, search exactly

A migration drops `ai_documentation_embedding_idx`. The planner then reads the rows of the
version through the version btree and sorts them by exact distance: the result is the
true top N of that version, whatever else the table holds, and whatever component filters
it. The cost grows with the number of chunks of one version, not with the number of
versions: about 30 ms for 5,000 chunks.

Alternatives:

- Iterative HNSW scan (`hnsw.iterative_scan`): tried first, no effect. It only resumes
  the scan when the filters leave fewer rows than the limit; here the 40 candidates hold
  more than five chunks of 8.1, just not the closest one.
- A higher `hnsw.ef_search`: 100 finds `controller.rst` today, but it is a guess to raise
  with each version indexed, and still approximate.
- A partial HNSW index per version: DDL for each version indexed, still approximate, and
  nothing for the component filter.

### The tests make the planner prefer an ordered Postgres index

On a table of a few dozen rows the planner picks a sequential scan and sorts, so a test
would pass even with the HNSW index. The tests turn `enable_sort` off, as the planner
behaves on the full table: if a Postgres index yielding rows in distance order exists, it is used,
and the test fails.

## Risks / Trade-offs

- [A version grows past tens of thousands of chunks and the exact sort gets slow] → the
  documentation of one version holds about 5,000; `app:documentation:evaluate` shows the
  time per search if it ever matters.
- [The store's `index_method: hnsw` suggests an HNSW index that no longer exists] → it is only
  read by the store's `setup()`, which the application never calls: the table comes from
  the migrations.

## Migration Plan

The migration drops the HNSW index; its `down()` creates it again. No reindexing is needed.
