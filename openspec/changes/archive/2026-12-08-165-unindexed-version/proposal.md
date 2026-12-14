# Proposal

## Why

Claude Code cannot pass a version to `search_documentation` (#165): it drops the type of
`version` from the tool it shows its model and sends `"7.2"` as the number `7.2`, which
the server refuses. No schema keeps it a string: a plain `"string"` breaks every search
without a version, since Claude Code then sends `null` itself. And when the version asked
is not indexed, both channels stop at naming the indexed versions, where the user asked
about another one.

## What Changes

MCP tool `search_documentation`:

- `version` also accepts a number, read as written, with ".0" added to a whole number:
  `7.2` is 7.2, `8` is 8.0. Symfony minor versions never go past 4, so the number is never
  ambiguous. `null` and leaving it out still search the latest indexed version.
- A version that is not indexed: nothing is searched; the client is told it is not
  indexed, which versions are, and to find the answer by its own means, saying the answer
  does not come from the indexed documentation. The server instructions say the same.

Assistant (chat):

- A version that is not indexed: nothing is searched; the assistant is told the same as
  the MCP client, and answers from its own knowledge, saying first that the answer does
  not come from the indexed documentation, with no source. It no longer asks which indexed
  version to answer from.

Reported to Claude Code: the conversion of numeric-looking strings, with the evidence.

Out of scope: indexing other versions.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `documentation`: DOC-R5 (instructions for a version that is not indexed), DOC-R6
  (a version given as a number), DOC-R12 (the message for a version that is not indexed).
- `chat`: CHAT-R29 removed (the assistant asked which indexed version to use), replaced by CHAT-R30 (it answers from its own knowledge).

## Impact

- `src/Documentation/Presentation/Mcp/Tool/SearchDocumentationTool.php`: the schema and
  type of `version`, the message for a version that is not indexed.
- `src/Chat/Infrastructure/Tool/DocumentationSearchTool.php`: the same message.
- `config/packages/mcp.yaml` (instructions) and `config/packages/ai.yaml` (system prompt).
- `README.md`: what happens to a version that is not indexed.
- Their tests.
