# ADR-0007 — A search asks for a scope, not a number of chunks

Date: 2026-12-09 · Status: accepted · Source: #170, #172

## Context

A precise search returns 5 chunks, too few to survey a topic. An MCP client needs a way
to ask for more, but a number would make the model guess how many chunks a question
deserves, and would freeze the limits into the contract of the tool.

## Decision

The MCP tool takes a scope, `precise` or `broad`, as a backed enum `SearchScope` in the
`Documentation` domain. The enum holds the number of chunks of each scope: 5 for
precise, 15 for broad. A missing or `null` scope is precise.

No other layer keeps a default number of chunks: every caller of the search passes the
limit of its scope (#172).

## Consequences

- The limits change in `SearchScope` without changing the contract of the tool.
- The MCP SDK publishes the enum values in the schema of the tool and refuses any other.
- The assistant searches with the precise scope.
