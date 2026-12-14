# Tasks

## 1. The assistant passes its limit

- [x] 1.1 Assert in `tests/Chat/Infrastructure/Tool/DocumentationSearchToolTest.php` that the assistant searches with `SearchScope::Precise->limit()`, then make `DocumentationSearchTool` pass it; verify the test passes

## 2. No default limit

- [x] 2.1 Remove the default of `$limit` from `DocumentationSearcherInterface::search()`, `PgVectorDocumentationSearcher` and `FakeDocumentationSearcher`, and pass the limit in `PgVectorDocumentationSearcherTest`; verify that test passes
- [x] 2.2 Remove the default of `$limit` from `ListDocumentationChunksQuery` and pass it in `ListDocumentationChunksQueryHandlerTest` and `ListDocumentationChunksQueryTest`; verify those tests pass
- [x] 2.3 Verify `grep -rn 'limit = 5' src tests` finds nothing, then run `composer lint` and the whole PHPUnit suite green

## Workflow follow-up

- Archive the change once the pull request is merged.
