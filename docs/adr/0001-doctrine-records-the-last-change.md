# ADR-0001 — Doctrine records when a chat was last changed

Date: 2026-11-26 · Status: accepted · Source: #93

## Context

A chat shows when it was last changed (CHAT-R6): creating it, renaming it, pinning it
or unpinning it moves that time; sending it back as it is does not.

`PUT /api/v1/chats/{id}` carries the whole chat as the client may change it, so every
call brings every field, changed or not. Telling a change from a repeat is needed
before the time can move.

## Decision

A command handler that updates a chat only sets the fields it received and saves the
chat. It compares nothing and does not set `updatedAt`.

`ChatUpdateListener`, a Doctrine `onFlush` listener in `Chat/Infrastructure/EventListener/`,
sets `updatedAt` from `ClockInterface` on every `Chat` entity Doctrine is about to
update. Doctrine schedules an update only for an entity whose fields differ from what
it loaded, so a chat sent back as it is writes nothing and keeps its time.

`updatedAt` is read-only on the Domain model: the persistence layer is the only writer.

## Consequences

- A handler that updates a chat stays a list of assignments followed by a save; a new
  field of the chat needs no code to move the last change.
- Any change written to a chat moves its last change. A field that must not move it
  has to be stored apart from the chat, as the messages are.
- To guarantee CHAT-R6, the proof lives where Doctrine runs: `DoctrineChatRepositoryTest`
  and the tests of the route. `FakeChatRepository` does not move `updatedAt`, so a
  handler test cannot assert it.
- Creation does not go through the listener: `DoctrineChatRepository::create()` sets
  both dates itself.
