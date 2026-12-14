# Tasks

## 1. The search port lists the indexed versions (refactor, no behaviour change)

- [x] 1.1 Replace `latestVersion(): ?string` with `versions(): array` (highest first) on `DocumentationSearcherInterface`, `PgVectorDocumentationSearcher` and `FakeDocumentationSearcher`; verify with `PgVectorDocumentationSearcherTest` cases: 8.1 and 8.2 indexed gives `['8.2', '8.1']`, 8.9 and 8.10 gives `['8.10', '8.9']`, chunks without a version are ignored, an empty table gives `[]`
- [x] 1.2 Replace `GetLatestDocumentationVersionQuery` and its handler with `ListDocumentationVersionsQuery`, and make the MCP tool, the evaluation command and the assistant's tool take the first version; verify with a handler test on the fake, and that `grep -rn "latestVersion\|GetLatestDocumentationVersion" src tests` finds nothing, and that `composer lint` and the whole PHPUnit suite pass unchanged

## 2. The assistant searches the version named (CHAT-R23, CHAT-R29)

- [x] 2.1 Add `?string $version = null` to `DocumentationSearchTool`, described as the version the user names in the question or earlier in the chat, pattern `^\d+\.\d+$`; verify in `DocumentationSearchToolTest` that a call with 8.1, indexed, searches 8.1, and that a call without version still searches the latest
- [x] 2.2 When the version is not indexed, answer "Symfony <v> is not indexed. Indexed versions: <v1>, <v2>." without searching; verify in `DocumentationSearchToolTest` that 7.4 with 8.2 and 8.1 indexed gets the message, no search and no source, and that an empty index still answers "The documentation index is empty." without searching
- [x] 2.3 Update the system prompt in `config/packages/ai.yaml`: pass the version the user names, in the question or earlier in the chat, the last one named; when the search says a version is not indexed, say so, name the indexed versions, and ask which of them to answer from, without answering; drop the sentence about only having the version searched; verify `bin/console lint:yaml config/packages/ai.yaml` and the chat functional tests pass
- [x] 2.4 Update `README.md` (the assistant searches the version named, the latest indexed one otherwise); verify by reading the paragraph

## 3. The MCP tool reports an unindexed version (DOC-R5, DOC-R6, DOC-R11, DOC-R12)

- [x] 3.1 Make `SearchDocumentationTool` answer "Symfony <v> is not indexed. Indexed versions: <v1>, <v2>." without searching when the version named is not indexed, and "The documentation index is empty." when nothing is indexed, with or without a version; verify in `SearchDocumentationToolTest`: 7.4 with 8.2 and 8.1 indexed gets the message and no search, 8.1 on an empty index gets the empty-index message and no search, 8.1 indexed is searched
- [x] 3.2 Rewrite the description of `version` (the version the user names, or else the one the project's composer.lock installs; leave it out otherwise; defaults to the latest indexed version) and add the same rule to the instructions in `config/packages/mcp.yaml`; verify `bin/console lint:yaml config/packages/mcp.yaml` as `.githooks/pre-commit` runs it, and the existing MCP tests pass

## 4. Integration

- [x] 4.1 Run `composer lint` and the whole PHPUnit suite; both pass
- [x] 4.2 With 8.1 and 8.2 indexed locally, ask in one chat "How do I create a route in Symfony 8.1?", then "And with attributes?", then "And in 8.2?", then "How do I create a route in Symfony 7.4?", then "8.2"; the sources are 8.1, 8.1, 8.2, none with a reply saying 7.4 is not indexed and asking whether to use 8.2 or 8.1, then 8.2
- [ ] 4.3 In Claude Code, restart the MCP server and ask a question in a project whose `composer.lock` installs Symfony 8.1; the client searches 8.1. Call the tool with 7.4; it answers that 7.4 is not indexed and names 8.2 and 8.1

## 5. Review fixes

- [x] 5.1 Return an `IndexedVersions` read model from the port and the query, ordering the versions with `version_compare()` and answering `latest()`, `contains()` and `all()`, and use it in both tools and the evaluation command; verify with `IndexedVersionsTest` (8.10 before 8.9, contains, empty) and the existing tests
- [x] 5.2 Compare the MCP tool schema without its descriptions, so that rewording them needs no test change; verify `SearchDocumentationToolTest` still checks types, patterns, defaults and that each description is a non-empty string
- [x] 5.3 Test that the assistant's tool takes a version not written "major.minor" ("8") as not indexed; verify in `DocumentationSearchToolTest`
- [x] 5.4 Add "otherwise leave the version out" to the MCP instructions and DOC-R5, as #160 says; verify `lint:yaml config/packages/mcp.yaml --parse-tags --no-check-schema`

- [x] 5.5 Describe `version` as a string written "major.minor" such as "8.1", after an MCP client sent the number 7.2, and tell MCP clients to name the indexed versions and never present another version's chunks as the answer for the one asked (DOC-R5, DOC-R6); verify `lint:yaml config/packages/mcp.yaml --parse-tags --no-check-schema` and the MCP tests

## Workflow follow-up

- After the pull request is merged, archive the change with `/openspec-archive-change` and commit the updated specs.
