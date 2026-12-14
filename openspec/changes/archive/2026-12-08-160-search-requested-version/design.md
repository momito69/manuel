# Design

## Context

See proposal.md for the motivation. Since #157 the search port answers the latest indexed
version, `DocumentationSearcherInterface::latestVersion()`, read from the `version` key of
the chunks' JSON metadata through DBAL. Three entry points use it: the assistant's search
tool (`Chat/Infrastructure/Tool/DocumentationSearchTool`) calls the port directly, the MCP
tool and the evaluation command go through `GetLatestDocumentationVersionQuery`.

The assistant receives the previous questions and replies of the chat, not the tool calls
made for them (CHAT-R26). The version the user named earlier is therefore only in the
text of the chat, and only the model can carry it to the next search.

## Goals / Non-Goals

**Goals:**

- One place that knows which versions are indexed, behind the search port.
- An unindexed version told apart from a question the documentation does not cover, on
  both channels.

**Non-Goals:**

- Remembering the version outside the chat history: no state on the chat, no column.
- Resolving a major alone ("Symfony 8") to a minor: #164 decides what happens then.
- Caching the list of versions: decided against until a measure calls for it, as for the
  latest version in #157.

## Decisions

### The search port lists the indexed versions

`latestVersion(): ?string` is replaced by `versions(): IndexedVersions`, a read model of
the Documentation domain holding the indexed versions, highest first, compared number by
number with `version_compare()` (8.10 after 8.9). It answers `latest()` (null for an empty
index), `contains()` and `all()`. One query answers both "which is the latest" and "is
this version indexed", so a call costs one round trip whether or not the client named a
version.

Ordering in the read model rather than in SQL puts the rule in one tested place, out of
the callers: before the review, three of them relied on a `string[]` being ordered and
took its first element. Being in the Documentation `Domain`, the type is the one place
the Chat module may share with it.

`GetLatestDocumentationVersionQuery` becomes `ListDocumentationVersionsQuery`, returning
`IndexedVersions`; the evaluation command takes its `latest()`.

Alternatives considered: keep `latestVersion()` and add `versions()` (two methods that
must agree on the ordering, two queries when a version is named and not indexed); or an
`isIndexed(string)` method (still a second query to name the indexed versions in the
message).

### The assistant's tool takes the version as an argument

`DocumentationSearchTool::__invoke()` gains `?string $version = null`, with the same
`major.minor` pattern as the MCP tool, described as the version the user names in the
question or earlier in the chat. The tool reads `versions()` once, then:

- empty list: "The documentation index is empty.", no search (CHAT-R28, unchanged);
- no version, or an indexed one: search it, as today;
- a version not in the list: no search, a message naming it and the indexed versions
  (CHAT-R29), the same as the MCP tool.

Answering from the latest version instead was rejected after trying it: an answer taken
from 8.2 to a question about 7.2 misleads even with a warning, and both channels now
behave the same. The assistant asks which indexed version to use; the user's answer is a
follow-up question naming a version, so the next search uses it (CHAT-R23).

The system prompt in `config/packages/ai.yaml` replaces "When the user asks about another
version, say first that you only have the documentation of the version the search named"
with: pass the version the user names, in the question or earlier in the chat, the last
one named; when the search says a version is not indexed, say so, name the indexed
versions, and ask which of them to answer from, without answering.

Carrying the version through follow-up questions is left to the model, which reads the
chat history (see Context). Tests never call a real model, so this is checked by hand.

### The MCP tool refuses an unindexed version

The MCP tool asks `ListDocumentationVersionsQuery` on every call, then: empty list,
"The documentation index is empty." (DOC-R11, now with or without a version); a version
not in the list, a message naming it and the indexed versions, and no search (DOC-R12);
otherwise, search the version named or the first one.

As for the assistant, the client's model decides what to do with the message (search
another version, ask the user), and #164 will ask the user through elicitation.

The `version` description and the server instructions in `config/packages/mcp.yaml` add
"the version the user names, or else the one the project's composer.lock installs". No
test copies these texts (they are configuration); they are checked by hand in an MCP
client.

### Wording

Both tools say "Symfony <version> is not indexed. Indexed versions: <v1>, <v2>." Each tool
owns its text, as the no-match messages today, since the two modules do not share code
for messages.

## Risks / Trade-offs

- [The model forgets to pass the version, or carries an old one too long] → the prompt
  says which version to pass; the follow-up scenarios are checked by hand in a chat after
  implementation.
- [The model passes "8" or "Symfony 8.1"] → the description and pattern give the format;
  a value that slips through is not in the list of versions, so it is handled as an
  unindexed version and named as such in the reply.
- [The user must send one more message to get an answer for an unindexed version] →
  accepted: an answer from another version would mislead, and the reply names the
  versions to pick from.
