# Tasks

## 1. The MCP tool accepts a number as version (DOC-R6)

- [x] 1.1 Declare `version` in `SearchDocumentationTool` with `#[Schema(definition: ...)]` as `["null", "string", "number"]` with the pattern `^\d+\.\d+$` and its description; verify in `SearchDocumentationToolTest` the listed schema, and that a call with the number 8.1 searches "8.1"
- [x] 1.2 Add ".0" to a whole number; verify in `SearchDocumentationToolTest` that the number 8 searches "8.0", that `null` searches the latest indexed version, and that the strings "latest" and "8" are still refused

## 2. A version that is not indexed is answered by other means (DOC-R5, DOC-R12, CHAT-R30)

- [x] 2.1 Make `SearchDocumentationTool` answer "Symfony <v> is not indexed. Indexed versions: <v1>, <v2>. Do not search it again: find the answer about Symfony <v> by your own means, and say that it does not come from the indexed documentation." without searching; verify in `SearchDocumentationToolTest` with 7.4 and 8.2, 8.1 indexed
- [x] 2.2 Same message in the assistant's `DocumentationSearchTool`; verify in `DocumentationSearchToolTest` with 7.4 and with "8"
- [x] 2.3 Rewrite the sentence on an unindexed version in the instructions of `config/packages/mcp.yaml` and the system prompt of `config/packages/ai.yaml`, with the exception to "base your answer on the chunks only"; verify `bin/console lint:yaml config/packages/ai.yaml` and `lint:yaml config/packages/mcp.yaml --parse-tags --no-check-schema`
- [x] 2.4 Update `README.md` (a version that is not indexed is answered by other means); verify by reading the paragraph

## 3. Integration

- [x] 3.1 Run `composer lint` and the whole PHPUnit suite; both pass
- [x] 3.2 Restart the desktop app, then in Claude Code call `search_documentation` with the version "7.2", then without a version; the first answers that 7.2 is not indexed and to find the answer by other means, the second returns 8.2 chunks
- [x] 3.3 In the app, ask "How do I create a route in Symfony 7.4?"; the reply says first that it does not come from the indexed documentation, answers, and has no source
- [x] 3.4 Update the bug report for Claude Code (null sent for an omitted argument) and show it to the user

## Workflow follow-up

- After the pull request is merged, archive the change with `/openspec-archive-change` and commit the updated specs.
