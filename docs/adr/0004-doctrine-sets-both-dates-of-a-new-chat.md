# ADR-0004 — Doctrine sets both dates of a new chat

Date: 2026-11-27 · Status: accepted · Source: #103 · Supersedes: the last consequence of ADR-0001

## Context

ADR-0001 lets a Doctrine listener move `updatedAt` when a chat changes, and leaves the
creation out: `DoctrineChatRepository::create()` read the clock and passed the same
instant as `createdAt` and `updatedAt`. The dates of a chat were set in two places, and
the repository needed a clock only for that.

## Decision

`ChatListener`, the listener of ADR-0001 under a new name, also listens to `prePersist`:
when a `Chat` entity is persisted, it reads the clock once and sets that instant as both
`createdAt` and `updatedAt`. The entity no longer takes its dates in its constructor,
and the repository has no clock.

The `createdAt` column is `updatable: false`: an update maps the Domain model onto the
entity, date of creation included, and Doctrine never writes that column back.

## Consequences

- One class sets the dates of a chat, at its creation and at each change; the
  repository builds and persists the entity, nothing more.
- A new chat has `updatedAt` equal to `createdAt`, from a single reading of the clock.
- Between `new` and `persist()`, the dates of the entity are not initialized: reading
  them there fails. Only the repository builds a chat, and it persists it at once.
- A `createdAt` changed on the entity in memory stays there until the chat is loaded
  again, and counts as a change for Doctrine, which then moves `updatedAt`. An update
  starts from the chat as loaded, so its date of creation is the same.
- To guarantee CHAT-R6, the proof stays in `DoctrineChatRepositoryTest` and the tests of
  the route, where Doctrine runs.
