# ADR-0005 — A message keeps the id its client chose

Date: 2026-11-27 · Status: accepted · Source: #100

## Context

ADR-0002 lets the client generate the id of a chat, so that a creation sent again
creates nothing; a repeat answers 204. A message differs: what the client waits for is
the reply of the assistant, and asking the model costs time and money.

The messages of a chat live in the message store of Symfony AI, one row per chat, the
whole conversation serialized as one JSON text. No database key covers the id of a
message. The agent saves the question before it calls the model, and skips a message
whose id is already stored. The command runs in a transaction on the same connection:
when answering fails with an error, the question is rolled back with it; a reply cut by
the search limit leaves the question stored without a reply.

Until now the server generated the id of a message, and the date of a message was read
from that id. A client id holds the clock of a device.

## Decision

The client generates the id of each message, a UUID version 7, validated on the
`Input/` class of the route and on the command.

A repeated send answers with the reply already stored, 200 as the first time, without
asking the model: the last answer before the next question, since a search may leave a
first answer before the final one. A question stored without a reply is asked again
when it is sent again. Anything else under an id the chat already holds,
another content or the id of a reply, is refused with a 409. The command handler takes
that decision from the messages of the chat, read before anything is asked.

An id is unique within its chat, checked by the code; another chat may hold the same
id.

The server dates a question by its own clock, stored in the metadata of the message.
The date of a message comes from that metadata, and from the time of its id when it has
none: the replies, whose id the server generates, and the messages stored before this
decision.

## Consequences

- A client may send a message again whenever it got no answer: it gets the reply once,
  and the model is asked once, unless the first answer failed.
- A repeat sent while the first send is being answered asks the model a second time;
  the version check of the store keeps one reply and answers the other send with a 409.
- A question whose answer failed, followed by other messages, cannot be asked again: its
  repeat is a 409.
- Making ids unique across chats would mean searching every chat of the store, or
  moving the messages out of it into a table of their own.
- The order of the messages is the order of the stored conversation, whatever their
  ids say.
- To guarantee CHAT-R13 to CHAT-R16, the proof lives in the tests of the route, of the
  handler and of the message repository.
