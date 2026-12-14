# Design

## Context

See proposal.md for the motivation. The version a chunk belongs to is not a column: it
is the `version` key of the JSON `metadata` of the symfony/ai PostgreSQL store table,
whose name the `app.documentation.table` parameter holds. The indexer already reaches
that table through the DBAL `Connection` to delete a version before reindexing it. The
search goes through the symfony/ai `StoreInterface`, which can filter on the metadata but
cannot aggregate over it.

The default version reaches the code through one constant,
`DocumentationRetrieverInterface::VERSION = '8.1'`, read by the assistant's search tool
(`Chat/Infrastructure/Tool/DocumentationSearchTool`), the MCP tool, and the inputs of the
two console commands.

## Goals / Non-Goals

**Goals:**

- One place that knows the latest indexed version, behind the search port.
- Callers that know which version they searched, so their messages can name it.

**Non-Goals:**

- Caching the latest version: decided against until a measure calls for it.
- Telling an explicit but unindexed version apart from a question the documentation does
  not cover.

## Decisions

### The search port answers the latest version

`DocumentationSearcherInterface` gains `latestVersion(): ?string`, `null` when no chunk
is indexed. The PgVector adapter asks the store table directly through DBAL, as the
indexer does:

```sql
SELECT metadata->>'version' FROM <table>
GROUP BY 1
ORDER BY string_to_array(metadata->>'version', '.')::int[] DESC
LIMIT 1
```

Casting to an integer array orders 8.10 after 8.9, which ordering the strings would not.

Alternative considered: a `?string $version` on `search()` that the adapter resolves.
Rejected in the grilling, because the callers would no longer know which version they
searched and the MCP messages name it (DOC-R9).

### Each entry point resolves the version itself

- The MCP tool, a Presentation class that only talks to the query bus, asks a new
  `GetLatestDocumentationVersionQuery` when the client names no version, then sends
  `ListDocumentationChunksQuery` with the version it got. Its `version` argument becomes
  `?string = null`, so the schema advertises no default.
- The evaluation command does the same before sending `EvaluateDocumentationSearchQuery`,
  and fails when the answer is `null`. Its `version` argument becomes optional,
  `?string = null`.
- The assistant's search tool, an adapter of the Chat module, calls the port directly as
  it does today, since Chat may depend on the Domain of Documentation.
- The index command's `version` argument loses its default and becomes required.

The `VERSION` constant goes: no code is left to read it. The queries keep a required
`string $version`: they search one version, and resolving the default is the caller's
job.

### Excerpt becomes chunk in every text read by a model or a person

The texts in scope: the description, the messages and the local variables of both search
tools, the deny message of `DocumentationSearchLimiter`, the system prompt of the
assistant in `config/packages/ai.yaml`, and the console summary and option descriptions
of the evaluation command.

### The rename is a separate commit

`DocumentationRetrieverInterface::retrieve()` becomes `DocumentationSearcherInterface::search()`,
`Infrastructure/Retriever/PgVectorDocumentationRetriever` becomes
`Infrastructure/Searcher/PgVectorDocumentationSearcher`, and the fake becomes
`FakeDocumentationSearcher`, as AGENTS.md names a service after what it does. This commit
goes first and changes no behaviour, so the later diffs only show behaviour.

## Risks / Trade-offs

- [The `latestVersion()` query scans the whole table on every default search] → A few
  thousand rows per version, a few milliseconds next to the seconds of a reply. A cache
  emptied at each indexing can come later if a measure shows the need.
- [Indexing a newer version switches the default at once] → The indexer writes a version
  in one transaction, so the default moves only when the whole version is committed;
  indexing a new version is the operator's decision to make it the default.
- [MCP clients that cached the old schema still send no version and now get 8.2] → That
  is the intended behaviour.
- [Reference questions written against 8.1 may rank differently on 8.2] → Rerun the
  evaluation on 8.2 before the pull request and show any regression.

## Migration Plan

Deploy, then index 8.2 in production if it is not there yet
(`app:documentation:index 8.2`), as `docs/deployment.md` will say. Rollback is a revert:
no data changes.
