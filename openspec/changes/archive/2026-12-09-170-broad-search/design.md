# Design

## Context

See proposal.md for the motivation. `SearchDocumentationTool` never passes `limit` to
`ListDocumentationChunksQuery`, whose default is 5 and whose `#[Assert\Range]` accepts 1 to
20. The `max_distance` and `margin` filters are applied by the query handler, after the
limit.

mcp/sdk 0.9 handles a backed enum parameter on both sides: the generated schema lists its
values in `enum` (plus `null` when the parameter is nullable), and the call casts the
argument with `tryFrom()`, refusing an unknown value as invalid arguments. A value of the
wrong JSON type is refused earlier, by the validation against the published schema.

Since #165 we know that Claude Code sends `null` for an argument the model leaves out,
filled from the schema's `"default": null`.

## Goals / Non-Goals

**Goals:**

- The client can ask for a broad search by intent, not by number.
- The limits stay on the server, tunable without changing the tool's contract.

**Non-Goals:**

- The assistant's `DocumentationSearchTool`, which keeps the default limit.
- Tuning fifteen with `documentation:evaluate`: done later if the comparison of #170 calls
  for it.

## Decisions

### A backed enum carries the scope and its limit

`App\Documentation\Domain\Enum\SearchScope`, backed by string, with the cases `Precise =
'precise'` and `Broad = 'broad'`, and a `limit(): int` method returning 5 or 15. The tool
passes `$scope->limit()` as `limit` to `ListDocumentationChunksQuery`.

The enum lives in `Domain/Enum/` because how wide a search goes is a business choice, not
a detail of MCP; the assistant can use it later without importing from `Presentation`.
Alternatives: two constants in the tool, which hides the mapping from tests and from a
second caller; or a parameter per limit in `services.yaml`, which nobody needs to change
per environment.

Typing the parameter with the enum lets the SDK publish `enum: ["precise", "broad"]` and
refuse any other value, so the tool writes no validation of its own.

### `scope` is nullable, `null` meaning precise

The parameter is `?SearchScope $scope = null`, and the tool falls back to
`SearchScope::Precise`. Like `version`, a client that sends `null` for an omitted argument
gets the default instead of a refusal. A non-nullable parameter with the default
`Precise` would publish `"default": "precise"` and be refused when the client sends
`null` anyway.

The description of `scope`, given with `#[Schema(description: ...)]`, says: `broad` to
survey a topic or list everything that exists, `precise` (the default) to look up one
name, option or behaviour.

## Risks / Trade-offs

- [Clients pick `broad` for every question, tripling the tokens] → the description ties
  `broad` to surveys; the comparison of #170 run after merging tells whether they do.
- [Fifteen chunks still miss part of a topic] → the query accepts up to twenty; the limit
  can move inside the enum without changing the contract.
