# ADR-0003 — A client UUID v7 orders the list of its user

Date: 2026-11-27 · Status: accepted · Source: #95

## Context

The chats are listed newest first and paged with the id of the last chat of a page as
cursor. A UUID version 7 starts with the time it was generated, so ordering by id
ordered the chats by the clock of the server while the server generated it.

Since ADR-0002 the client generates the id: its time is the clock of the device. A
device whose clock is wrong would place its chats at the wrong place in the list.

Ordering by a time the server sets needs a cursor carrying that time and the id, or a
second id the server generates for each chat only to order them.

## Decision

The lists keep ordering and paging by id. The API trusts the time inside a UUID
version 7 sent by a client, whatever it says.

## Consequences

- The list, its cursor and its index stay as they were; nothing is stored to order the
  chats.
- A device whose clock is wrong misplaces the chats it creates in the list of its own
  user, and nowhere else: every list is filtered by its owner. Devices set their clock
  from the network, and a clock far off breaks HTTPS before it reaches the API.
- The `createdAt` of a chat is still set by the server: the list may show a chat out of
  the order of its `createdAt`.
- Ordering by a server time is the change to make if a misplaced chat ever matters; it
  supersedes this decision with a new ADR.
