# Design

## Context

See proposal.md for the motivation. Seen in Claude Code 2.1.336 on 08/12/2026:

- the tool shown to the model has no type for `version`, whether the server declares it
  `["null", "string"]` or `anyOf` string/null; the model's `"7.2"` arrives as the number
  `7.2`, and a value written in quotes arrives with its quotes;
- when the model leaves `version` out, Claude Code sends `"version": null`, filled from the
  schema's `"default": null`; with `version` typed `"string"` alone, every search without
  a version was refused.

mcp/sdk 0.9 validates the arguments against the published schema, then casts each one to
the type of its PHP parameter: for `?string`, `(string) $argument`, so `7.2` becomes
"7.2" and `8` becomes "8".

Since #160 both tools answer a version that is not indexed with "Symfony <v> is not
indexed. Indexed versions: <v1>, <v2>." and search nothing; the assistant then asks which
indexed version to answer from (CHAT-R29, replaced by CHAT-R30), and the MCP instructions tell the client to name
the indexed versions to the user (DOC-R5).

## Goals / Non-Goals

**Goals:**

- Claude Code searches the version its model names.
- A version that is not indexed leads to an answer, found outside Manuel and said to be so.

**Non-Goals:**

- A fix in Claude Code: reported, not waited for.
- Indexing other versions.

## Decisions

### The MCP tool accepts a number as version

`#[Schema(definition: [...])]` declares `version` as `"type": ["null", "string",
"number"]` with the same pattern, which JSON Schema applies to strings only, and the same
description. The parameter stays `?string`, so the SDK casts the number; the tool adds
".0" when the result has no dot (`8` → "8.0"). A number such as 8.15 becomes "8.15", which
is not indexed, and is answered as such.

Reading a number back is safe because Symfony minor versions never go past 4 (x.0 to x.4):
7.2 cannot stand for 7.20. The ordering by `version_compare()` (8.9 before 8.10) stays as
it is.

The string pattern and `null` keep their meaning: "latest" or "8" as strings are refused,
`null` and leaving the argument out search the latest indexed version.

### One message for a version that is not indexed

Both tools answer:

"Symfony 7.4 is not indexed. Indexed versions: 8.2, 8.1. Do not search it again: find the
answer about Symfony 7.4 by your own means, and say that it does not come from the indexed
documentation."

Each tool keeps its own text, as today.

### The instructions and the prompt follow

- `config/packages/mcp.yaml`: "When a search says that a version is not indexed, find the
  answer by your own means and say that it does not come from the indexed documentation;
  never present the chunks of another version as the answer for the one asked."
- `config/packages/ai.yaml`: the sentence on an unindexed version becomes: say first that
  the answer does not come from the indexed documentation, then answer from your own
  knowledge of that version. It is the one case where the assistant answers beyond the
  chunks; the rule "base your answer on the chunks only" names it as the exception.
  Sources come only from the chunks found, so the reply has none.

No test copies these texts; they are checked by hand.

## Risks / Trade-offs

- [The assistant answers from memory, which may be wrong for that version] → accepted by
  #165; the reply says it does not come from the documentation and carries no source.
- [A client sends a negative or huge number] → it becomes a version that is not indexed,
  answered as such; nothing is searched.
