# Proposal

## Why

`search_documentation` returns at most five chunks, whatever the question (#170). That
fits a precise lookup, not a survey of a topic: asked how to configure a service with PHP
attributes in Symfony 8.2, two searches (about 4,000 tokens) found half the attributes
that the three pages document, where reading those pages through web-fetch found them all
for 104,158 tokens. A client that needs a wider view has no way to ask Manuel for it, so it
goes to the web at 25 times the cost.

## What Changes

MCP tool `search_documentation`:

- A new optional argument `scope`, `precise` (the default) or `broad`. The client states
  its intent and the server picks the number of chunks: at most five for `precise`, as
  today, at most fifteen for `broad`. The client is not asked for a number: an LLM cannot
  weigh what a few more chunks cost and would likely ask for the maximum every time.
- The description of `scope` tells the client to use `broad` to survey a topic or list
  everything that exists, and `precise` to look up one name, option or behaviour.
- Any other value of `scope` is refused as invalid, and nothing is searched.
- The closeness filters (DOC-R7) still apply, so a broad search may return fewer than
  fifteen chunks.

Out of scope: the search tool of the assistant (chat), which keeps five chunks; letting
the client pass a number.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `documentation`: DOC-R6 (the MCP tool returns at most five chunks, or fifteen when the
  client asks for a broad search; `scope` is described and validated).

## Impact

- `src/Documentation/Presentation/Mcp/Tool/SearchDocumentationTool.php`: the `scope`
  argument and the limit it passes to `ListDocumentationChunksQuery`.
- A new enum for the scope and its limit.
- `README.md`: the arguments of `search_documentation`.
- `tests/Documentation/Presentation/Mcp/Tool/SearchDocumentationToolTest.php`.
- After merging: the comparison of #170 run again with `scope: broad`, its result noted
  on the issue.
