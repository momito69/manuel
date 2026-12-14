# Tasks

## 1. The scope and its limit (DOC-R6)

- [x] 1.1 Create the backed enum `SearchScope` in `src/Documentation/Domain/Enum/` with `Precise` and `Broad` and `limit()`; verify in `tests/Documentation/Domain/Enum/SearchScopeTest.php` that `precise` gives 5 and `broad` gives 15

## 2. The MCP tool takes a scope (DOC-R6)

- [x] 2.1 Add `?SearchScope $scope = null` with its description to `SearchDocumentationTool`; verify in `SearchDocumentationToolTest` the listed schema (`enum` of `precise`, `broad` and `null`, the description)
- [x] 2.2 Pass the limit of the scope to `ListDocumentationChunksQuery`, `precise` when the scope is left out or `null`; verify in `SearchDocumentationToolTest` that a search without a scope, with `null` or with `precise` asks for 5 chunks, and with `broad` for 15
- [x] 2.3 Verify in `testRejectsInvalidArguments` that the scope "wide" and 15 are refused as invalid and that nothing is searched
- [x] 2.4 Update `README.md` (the optional scope of `search_documentation`); verify by reading the paragraph

## 3. Integration

- [x] 3.1 Run `composer lint` and the whole PHPUnit suite; both pass
- [x] 3.2 Restart the desktop app, then in Claude Code call `search_documentation` on "service attributes" in 8.2 with the scope `broad`, then without a scope; the first returns up to 15 chunks, the second up to 5

## Workflow follow-up

- After the pull request is merged, run the comparison of #170 again with `scope: broad` and note its result on the issue.
- Archive the change with `/openspec-archive-change` and commit the updated specs.
