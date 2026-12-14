# Proposal

## Why

The glossary (#155) settled three words the code and the specs do not follow yet (#157).
The search falls back to Symfony 8.1, although 8.2 is indexed since #129, so a question
naming no version is answered from an older documentation. The texts the tools send and
the specs say "excerpt" where the glossary says chunk. And the search port is named after
"retrieval", a word the glossary avoids for search.

## What Changes

Behaviour:

- A search naming no version is made in the latest indexed version, the highest one
  holding chunks, compared as a version (8.10 is after 8.2). This holds for the
  assistant, the MCP tool `search_documentation` and the evaluation command. Each names
  the version it actually searched.
- The MCP tool's `version` argument no longer advertises a default in its schema; its
  description says it defaults to the latest indexed version.
- **BREAKING** (operator only): `app:documentation:index` requires a version; it no
  longer indexes 8.1 when none is given.
- When no version is indexed at all, the assistant and the MCP tool say the
  documentation index is empty instead of searching, and the evaluation command fails.
- Every text the tools or the console send to a model or a person says "chunk" instead
  of "excerpt": the descriptions and messages of the assistant's search tool and of the
  MCP tool, and the evaluation summary.

Vocabulary only, no behaviour change:

- The documentation and chat specs say "chunk" instead of "excerpt" in every
  requirement, titles included.

Code only, no behaviour change:

- The search port and its adapter are renamed after search:
  `DocumentationSearcherInterface::search()`, `PgVectorDocumentationSearcher`.

Out of scope: a version named explicitly but not indexed keeps today's behaviour (no
chunk found).

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `documentation`: DOC-R1 (indexing requires a version), DOC-R6 (MCP default version),
  DOC-R9 (no-match message), DOC-R10 (evaluation default version) change behaviour; a new
  requirement covers the empty index; DOC-R2, DOC-R3, DOC-R4, DOC-R7 and DOC-R8 change
  wording only (excerpt → chunk).
- `chat`: CHAT-R23 (the assistant searches the latest indexed version) changes behaviour;
  CHAT-R24 and CHAT-R27 change wording only.

## Impact

- `src/Documentation`: the search port and its PgVector adapter (renamed, plus the latest
  version lookup), the MCP tool, the console inputs and the evaluation command and query.
- `src/Chat/Infrastructure/Tool/DocumentationSearchTool.php`: version and wording.
- Tests of those classes and the fake of the port.
- `README.md`, `docs/deployment.md`, `docs/search-questions.yaml`, `docs/demo-questions.md`.
- MCP clients: the schema of `search_documentation` changes (no `default` on `version`).
