# ADR-0006 — The search sorts every chunk of its version by exact distance

Date: 2026-12-10 · Status: accepted · Source: #159

## Context

The index holds the chunks of every version in one table. An approximate nearest
neighbour index (HNSW) answered a search with its 40 nearest candidates across all
versions, and only then kept those of the version and component asked. A close chunk of
8.1 could be left out because the 40 candidates held chunks of 8.2 instead: adding a
version changed the results of another (DOC-R3).

Raising the number of candidates found that chunk again, but only up to the next version
indexed, and the results stayed approximate.

## Decision

The index has no approximate nearest neighbour index. A search reads every chunk of its
version through the btree on the version and sorts them by exact distance.

## Consequences

- The results of a search depend only on the chunks its filters keep: indexing another
  version or restricting to a component never changes the order of the others.
- The cost of a search grows with the chunks of one version, not with the number of
  versions: about 30 ms for the 5,000 chunks of 8.1 when this was decided, against
  1.5 ms with the HNSW index.
- The tests turn `enable_sort` off, so that an index yielding rows in distance order
  would be used, and caught, even on a table of a few rows.
