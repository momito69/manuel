# Proposal

## Why

The number of chunks a precise search returns, 5, is written four times: in
`SearchScope::Precise->limit()` (#170) and as the default `$limit` of
`ListDocumentationChunksQuery`, `DocumentationSearcherInterface::search()` and
`PgVectorDocumentationSearcher`. Changing the precise limit in the enum would leave the
three other defaults silently disagreeing with it (#172).

## What Changes

- `limit` loses its default in `ListDocumentationChunksQuery`,
  `DocumentationSearcherInterface::search()` and `PgVectorDocumentationSearcher`: every
  caller passes its limit.
- The assistant's `DocumentationSearchTool` (chat) passes `SearchScope::Precise->limit()`,
  so it still returns at most five chunks. It imports the enum from the `Documentation`
  domain, which the module rules allow.
- The MCP tool already passes `$scope->limit()` and does not change.

No behaviour changes: the MCP tool and the assistant return the same chunks as today.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

None: DOC-R6 and the chat search requirement keep their limits, so the change sets
`skip_specs`.

## Impact

- `src/Documentation/Application/Query/ListDocumentationChunksQuery.php`
- `src/Documentation/Domain/Port/DocumentationSearcherInterface.php`
- `src/Documentation/Infrastructure/Searcher/PgVectorDocumentationSearcher.php`
- `src/Chat/Infrastructure/Tool/DocumentationSearchTool.php`
- `tests/Documentation/Fake/FakeDocumentationSearcher.php` and the tests that relied on the
  default: `PgVectorDocumentationSearcherTest`, `ListDocumentationChunksQueryHandlerTest`,
  `ListDocumentationChunksQueryTest`, `Chat/Infrastructure/Tool/DocumentationSearchToolTest`.
