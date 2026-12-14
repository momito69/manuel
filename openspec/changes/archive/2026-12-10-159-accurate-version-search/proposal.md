# Proposal

## Why

Indexing a second version degrades the search of the first one (#159). The HNSW index
hands back its 40 nearest neighbours (`hnsw.ef_search`) across every version, and only
then does the version filter drop those of the other versions. 8.1 and 8.2 are nearly the
same text, so about half the candidates go: with 8.2 indexed next to 8.1,
`controller.rst` leaves the top 10 for "MapRequestPayload validation failed status code
422" in 8.1, and `docs/search-questions.yaml` finds 21 expected pages out of 23 in the top
5 instead of 22. The component filter (DOC-R4) drops even more candidates, for the same
reason.

## What Changes

- A search returns the same chunks, in the same order, whatever other versions the index
  holds (DOC-R3).
- A search restricted to a component returns the same chunks, in the same order,
  whatever other pages the index holds (DOC-R4).
- The approximate HNSW index on the embeddings is dropped: a search reads every chunk of
  its version through the version btree and sorts them by exact distance.

Out of scope: a partial HNSW index per version; tuning `hnsw.ef_search`; the closeness filters
(DOC-R7), which apply after the search as today.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `documentation`: DOC-R3 (the chunks of other versions do not change a search) and
  DOC-R4 (the chunks of other pages do not change a search restricted to a component).

## Impact

- A migration dropping `ai_documentation_embedding_idx`; no change to the searcher.
- `tests/Documentation/Infrastructure/Searcher/PgVectorDocumentationSearcherTest.php`:
  chunks of another version, and of other pages, closer to the question.
- Every caller of the searcher benefits: the MCP tool, the assistant's search tool and
  `app:documentation:evaluate`.
- After merging: `app:documentation:evaluate docs/search-questions.yaml 8.1` with 8.1 and
  8.2 indexed, its result noted on #159.
