# Tasks

## 1. Rename the search port (refactor, no behaviour change)

- [x] 1.1 Rename `DocumentationRetrieverInterface::retrieve()` to `DocumentationSearcherInterface::search()`, `Infrastructure/Retriever/PgVectorDocumentationRetriever` to `Infrastructure/Searcher/PgVectorDocumentationSearcher`, its test, and `tests/Documentation/Fake/FakeDocumentationRetriever` to `FakeDocumentationSearcher`, then update every caller; verify `grep -ri retriev src tests` finds nothing, and `composer lint` and the whole PHPUnit suite pass unchanged

## 2. Latest indexed version (DOC-R6, CHAT-R23)

- [x] 2.1 Add `latestVersion(): ?string` to `DocumentationSearcherInterface` and the PgVector adapter (DBAL query ordering `string_to_array(...)::int[]`), and to the fake; verify with `PgVectorDocumentationSearcherTest` cases: 8.1 and 8.2 indexed gives 8.2, 8.9 and 8.10 gives 8.10, an empty table gives `null`
- [x] 2.2 Add `GetLatestDocumentationVersionQuery` and its handler in `Documentation/Application/Query/`; verify with a handler test on the fake
- [x] 2.3 Make the assistant's search tool search the latest version, and answer "The documentation index is empty." without searching when there is none (CHAT-R23, CHAT-R28); verify in `DocumentationSearchToolTest` that the fake gets the latest version, and that an empty fake gets the message and no search
- [x] 2.4 Make `version` of the MCP tool `?string = null`, described as defaulting to the latest indexed version, resolve it through `GetLatestDocumentationVersionQuery`, name the version searched in the no-match message, and report an empty index without searching (DOC-R6, DOC-R9, DOC-R11); verify in `SearchDocumentationToolTest`: the schema has no `default`, a call without version searches the latest, the no-match message names it, an empty index gets the message and no search
- [x] 2.5 Make the version of `app:documentation:evaluate` optional and resolved the same way, failing with "The documentation index is empty." when there is none (DOC-R10); verify in `DocumentationEvaluateCommandTest`
- [x] 2.6 Make the version of `app:documentation:index` required and remove the `VERSION` constant (DOC-R1); verify in the index command test that a call without version is refused and nothing is indexed, and that `grep -rn "::VERSION" src tests` finds no use of it
- [x] 2.7 Update `README.md` (no "8.1 by default", MCP version defaults to the latest indexed one), `docs/deployment.md` (index 8.2), and the headers of `docs/search-questions.yaml` and `docs/demo-questions.md` (no version); verify `grep -n "8\.1" README.md docs/*.md docs/*.yaml` only finds explicit examples

## 3. Excerpt becomes chunk (DOC-R2 to DOC-R10, CHAT-R24, CHAT-R27)

- [x] 3.1 Replace "excerpt" with "chunk" in the descriptions, messages and local variables of both search tools, the deny message of `DocumentationSearchLimiter`, the system prompt in `config/packages/ai.yaml`, and the summary and option descriptions of `app:documentation:evaluate`, updating the tests that assert those texts; verify `grep -rni excerpt src config tests` finds nothing and the suite passes

## 4. Integration

- [x] 4.1 Run `composer lint` and the whole PHPUnit suite; both pass
- [x] 4.2 With 8.1 and 8.2 indexed locally, run `app:documentation:evaluate docs/search-questions.yaml` without a version and compare with the run on 8.1; show any expected page that ranks lower before touching the questions
- [x] 4.3 Ask the assistant one question in a chat and call the MCP tool once without a version; both answer from 8.2

## Workflow follow-up

- After the pull request is merged, archive the change with `/openspec-archive-change` and commit the updated specs.
- Index 8.2 in production if it is not there yet, as `docs/deployment.md` says.
