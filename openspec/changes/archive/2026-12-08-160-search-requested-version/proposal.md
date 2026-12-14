# Proposal

## Why

Since #157 the assistant always searches the latest indexed version (#160). Asked "How do
I create a route in Symfony 8.1?", it searches 8.2 and can only say that it has the 8.2
documentation, even when 8.1 is indexed. The MCP tool already takes a version, but when
that version is not indexed it answers as if the documentation did not cover the
question, and nothing tells MCP clients to pass the version their user is on.

## What Changes

Assistant (chat):

- The assistant searches the version the user names, "major.minor", in the question or
  earlier in the chat; a version named later replaces it. With no version named, it still
  searches the latest indexed version.
- When the named version is not indexed, nothing is searched: the assistant is told so
  with the indexed versions, and its reply says that the version is not indexed, names
  the indexed ones, and asks which of them to answer from.

MCP tool `search_documentation`:

- When the client names a version that is not indexed, the tool says so and names the
  indexed versions, instead of saying that no chunk matches; it searches nothing.
- The description of `version` and the server instructions tell the client to pass the
  version the user names, else the one the project's `composer.lock` installs, else none.

Out of scope: asking the user for the version when none is known (#164), a version given
as a major only, a version picker in the app.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `chat`: CHAT-R23 (the assistant searches the version named, the latest one otherwise);
  a new requirement covers a version that is not indexed.
- `documentation`: DOC-R5 (server instructions on the version), DOC-R6 (description of
  `version`), DOC-R9 (its first scenario searched 7.4, which becomes the unindexed case);
  a new requirement covers a version that is not indexed.

## Impact

- `src/Documentation`: the search port, its PgVector adapter and its fake list the indexed
  versions instead of returning the latest one; the latest-version query becomes a query
  listing the versions, used by the MCP tool and the evaluation command.
- `src/Chat/Infrastructure/Tool/DocumentationSearchTool.php`: a `version` argument.
- `config/packages/ai.yaml` (system prompt) and `config/packages/mcp.yaml` (instructions).
- `README.md`: what the assistant searches.
- MCP clients: the description of `version` and the instructions change, not the schema.
