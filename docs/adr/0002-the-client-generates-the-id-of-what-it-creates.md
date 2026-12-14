# ADR-0002 — The client generates the id of what it creates

Date: 2026-11-27 · Status: accepted · Source: #95

## Context

When the server generates the id, a creation whose response is lost leaves the client
unable to tell whether the resource exists: sending it again creates a second one. The
client also has to wait for the response before it can use what it created.

`PUT /api/v1/chats/{id}` already exists and replaces a whole chat. A creation sent again
late through it would rename and unpin a chat the user changed since, which CHAT-R11
forbids.

## Decision

The client generates the id of what it creates, a UUID version 7, and sends it in the
body of the `POST` that creates it. The id is validated as a UUID version 7 both on the
`Input/` class of the route and on the command.

The creation is idempotent per user:

- the id is free: the resource is created, the route answers 201 with a `Location`
  header and no body;
- the id is the user's already: nothing is created or changed, the route answers 204;
- the id belongs to another user: the creation is refused with a 409 problem that shows
  nothing of the other resource.

The command handler reads before it writes, through the repository port, and returns
whether it created the resource. The route turns that into 201 or 204.

## Consequences

- A client may send a creation again whenever it got no answer: any 2xx means the
  resource exists under its id.
- Two identical creations at the same moment both pass the check; one fails on the
  primary key and answers 500. Sent again, it answers 204: nothing is lost or
  duplicated.
- The creation of a resource answers no body: the client already holds the id and what
  it sent.
- To guarantee CHAT-R10 to CHAT-R12, the proof lives in the tests of the route and of
  the handler.
- The messages of a chat (#100) are expected to follow the same pattern.
