# Chat Specification

## Purpose

The chats a user holds with the assistant, how they are kept and listed.

## Requirements

### Requirement: CHAT-R1 — Only the owner pins and unpins a chat
Source: #84

The system SHALL let the owner of a chat pin it and unpin it, and SHALL record when it
was pinned, by its own clock. IF a user who does not own a chat pins, unpins or deletes
it, THEN the system SHALL answer as if the chat did not exist, and SHALL leave it unchanged.

#### Scenario: pinning then unpinning
- **GIVEN** a chat of the user, not pinned
- **WHEN** the user pins it
- **THEN** the chat is pinned, with the time it was pinned
- **WHEN** the user unpins it
- **THEN** the chat is no longer pinned

#### Scenario: chat of another user
- **GIVEN** a chat of Alice
- **WHEN** Bob pins it
- **THEN** Bob is told the chat does not exist
- **AND** Alice's chat is not pinned

### Requirement: CHAT-R2 — Pinning again keeps the first pin time
Source: #84

WHEN the user pins a chat that is already pinned, the system SHALL keep the time of its
first pin.

#### Scenario: pinned twice
- **GIVEN** a chat pinned on 25 November
- **WHEN** the user pins it again on 26 November
- **THEN** the chat is still pinned since 25 November

### Requirement: CHAT-R3 — Pinned chats are listed apart, most recently pinned first
Source: #84

WHEN the user lists their pinned chats, the system SHALL list only those, the most
recently pinned first.

#### Scenario: two pinned chats
- **GIVEN** a chat pinned at 9:00, another pinned at 10:00, and a third not pinned
- **WHEN** the user lists their pinned chats
- **THEN** the chat pinned at 10:00 comes first, then the one pinned at 9:00, and nothing else

### Requirement: CHAT-R4 — The other chats are listed without the pinned ones
Source: #84

WHEN the user lists the chats that are not pinned, the system SHALL leave the pinned
ones out, so that no chat shows both among the pinned chats and among the others. WHEN
the user lists their chats without asking for either, the system SHALL list them all.

#### Scenario: listing the others
- **GIVEN** a pinned chat and a chat that is not pinned
- **WHEN** the user lists the chats that are not pinned
- **THEN** only the chat that is not pinned is listed

#### Scenario: listing all of them
- **GIVEN** a pinned chat and a chat that is not pinned
- **WHEN** the user lists their chats without asking for either
- **THEN** both are listed

### Requirement: CHAT-R5 — A deleted chat leaves the pinned ones
Source: #84

WHEN the user deletes a pinned chat, the system SHALL no longer list it among the pinned
chats.

#### Scenario: deleting a pinned chat
- **GIVEN** a pinned chat
- **WHEN** the user deletes it
- **THEN** the pinned chats no longer include it

### Requirement: CHAT-R6 — A chat records when it was last changed
Source: #85, #93

The system SHALL record when a chat was last changed, by its own clock: WHEN the chat is
created, and again WHEN the user pins it, unpins it or renames it. WHEN the user pins a
chat that is already pinned, unpins one that is not, or renames a chat to the title it
already has, the system SHALL leave its last change unchanged. WHEN a question is asked
in a chat, the system SHALL leave its last change unchanged. The system SHALL show the
last change of each chat it lists.

#### Scenario: a new chat
- **GIVEN** no chat
- **WHEN** the user creates a chat at 9:00, then lists their chats
- **THEN** the chat is listed with 9:00 as its last change

#### Scenario: pinning and unpinning
- **GIVEN** a chat created at 9:00
- **WHEN** the user pins it at 10:00, then unpins it at 11:00
- **THEN** its last change is 10:00 after the pin, and 11:00 after the unpin

#### Scenario: pinning a pinned chat again
- **GIVEN** a chat pinned at 10:00
- **WHEN** the user pins it again at 11:00
- **THEN** its last change is still 10:00

#### Scenario: renaming
- **GIVEN** a chat created at 9:00
- **WHEN** the user renames it at 10:00
- **THEN** its last change is 10:00

#### Scenario: renaming to the same title
- **GIVEN** a chat titled "Routing" whose last change is 9:00
- **WHEN** the user renames it to "Routing" at 10:00
- **THEN** its last change is still 9:00

#### Scenario: asking a question
- **GIVEN** a chat whose last change is 9:00
- **WHEN** the user asks a question in it at 10:00
- **THEN** its last change is still 9:00

### Requirement: CHAT-R7 — Only the owner renames a chat
Source: #93

The system SHALL let the owner of a chat replace its title with one of their own, and
SHALL show the new title wherever it lists the chat. IF a user who does not own a chat
renames it, THEN the system SHALL answer as if the chat did not exist, and SHALL leave
its title unchanged.

#### Scenario: renaming a chat
- **GIVEN** a chat of the user, titled "New chat"
- **WHEN** the user renames it to "Routing"
- **THEN** the chat is listed with the title "Routing"

#### Scenario: chat of another user
- **GIVEN** a chat of Alice, titled "Routing"
- **WHEN** Bob renames it to "Mine"
- **THEN** Bob is told the chat does not exist
- **AND** Alice's chat is still titled "Routing"

### Requirement: CHAT-R8 — A title is kept as it is sent, and has limits
Source: #93, #98

WHEN the user creates a chat with a title of their own, or renames a chat, the system
SHALL keep the title as it is sent, with the spaces before and after it. IF the title is
empty, made of spaces only, or longer than 255 characters, THEN the system SHALL refuse
it and say why; a chat being renamed keeps its title, and no chat is created.

#### Scenario: spaces around the title of a new chat
- **GIVEN** no chat
- **WHEN** the user creates a chat titled "  Routing  "
- **THEN** the chat is titled "  Routing  "

#### Scenario: spaces around the title
- **GIVEN** a chat titled "New chat"
- **WHEN** the user renames it to "  Routing  "
- **THEN** the chat is titled "  Routing  "

#### Scenario: blank title
- **GIVEN** a chat titled "Routing"
- **WHEN** the user renames it to a title made of spaces only
- **THEN** the title is refused
- **AND** the chat is still titled "Routing"

#### Scenario: title too long
- **GIVEN** a chat titled "Routing"
- **WHEN** the user renames it to a title of 256 characters
- **THEN** the title is refused
- **AND** the chat is still titled "Routing"

#### Scenario: title too long with its spaces
- **GIVEN** a chat titled "Routing"
- **WHEN** the user renames it to a title of 255 characters with a space before and after it
- **THEN** the title is refused
- **AND** the chat is still titled "Routing"

### Requirement: CHAT-R9 — Renaming and pinning leave each other alone
Source: #93

WHEN the user renames a chat, the system SHALL leave it pinned or not as it was, with
the time it was pinned. WHEN the user pins or unpins a chat, the system SHALL leave its
title unchanged.

#### Scenario: renaming a pinned chat
- **GIVEN** a chat titled "New chat", pinned at 9:00
- **WHEN** the user renames it to "Routing" at 10:00
- **THEN** the chat is still pinned since 9:00

#### Scenario: pinning a renamed chat
- **GIVEN** a chat renamed to "Routing", not pinned
- **WHEN** the user pins it
- **THEN** the chat is still titled "Routing"

### Requirement: CHAT-R10 — The user creates a chat under an identifier they chose
Source: #95

WHEN the user creates a chat, the system SHALL create it under the identifier the user
sent with the creation, and SHALL answer that the chat was created, with nothing the
user has to read back. IF the creation carries no identifier, or one
that is not a UUID version 7, THEN the system SHALL refuse it and say why, and no chat
is created.

#### Scenario: creating a chat
- **GIVEN** no chat
- **WHEN** the user creates a chat titled "Routing" under an identifier they generated
- **THEN** the user is told the chat was created, and the answer holds nothing they did not send
- **AND** the user's chats include one under that identifier, titled "Routing"

#### Scenario: no identifier
- **GIVEN** no chat
- **WHEN** the user creates a chat without an identifier
- **THEN** the creation is refused, and the user is told the identifier is missing
- **AND** no chat is created

#### Scenario: identifier that is not a UUID version 7
- **GIVEN** no chat
- **WHEN** the user creates a chat under a UUID version 4
- **THEN** the creation is refused, and the user is told the identifier is not valid
- **AND** no chat is created

### Requirement: CHAT-R11 — Creating a chat again changes nothing
Source: #95

WHEN the user creates a chat under the identifier of one of their own chats, the system
SHALL NOT create a second chat, SHALL leave the existing one as it is, with its title,
its pin and its last change, and SHALL answer that the creation succeeded without
creating anything.

#### Scenario: the same creation sent twice
- **GIVEN** the user created a chat titled "Routing" under an identifier
- **WHEN** the user sends the same creation again
- **THEN** the creation succeeds, and the user is told nothing was created
- **AND** the user still has one chat under that identifier

#### Scenario: sent again after a rename and a pin
- **GIVEN** a chat created under an identifier with the title "New chat", since renamed to "Routing" and pinned at 9:00
- **WHEN** the user creates a chat titled "New chat" under that identifier at 10:00
- **THEN** the creation succeeds, and the user is told nothing was created
- **AND** the chat is still titled "Routing", pinned since 9:00, with the last change it had

### Requirement: CHAT-R12 — An identifier taken by another user's chat is refused
Source: #95

IF the user creates a chat under the identifier of a chat they do not own, THEN the
system SHALL refuse the creation without showing anything of that chat, SHALL create no
chat, and SHALL leave the other user's chat unchanged.

#### Scenario: identifier of a chat of another user
- **GIVEN** a chat of Alice, titled "Routing"
- **WHEN** Bob creates a chat titled "Mine" under its identifier
- **THEN** the creation is refused, and the answer shows nothing of Alice's chat
- **AND** Bob has no chat under that identifier
- **AND** Alice's chat is still titled "Routing"

### Requirement: CHAT-R13 — The user sends a message under an identifier they chose
Source: #100

WHEN the user sends a message in one of their chats, the system SHALL store it under the
identifier the user sent with it, and SHALL answer with the reply of the assistant. IF
the message carries no identifier, or one that is not a UUID version 7, THEN the system
SHALL refuse it and say why, SHALL store nothing and SHALL NOT ask the assistant.

#### Scenario: sending a message
- **GIVEN** a chat of the user with no message
- **WHEN** the user sends "How do I create a route?" under an identifier they generated
- **THEN** the user gets the reply of the assistant
- **AND** the messages of the chat are that question, under that identifier, then the reply

#### Scenario: no identifier
- **GIVEN** a chat of the user
- **WHEN** the user sends a message without an identifier
- **THEN** the message is refused, and the user is told the identifier is missing
- **AND** the chat holds no new message, and the assistant was not asked

#### Scenario: identifier that is not a UUID version 7
- **GIVEN** a chat of the user
- **WHEN** the user sends a message under a UUID version 4
- **THEN** the message is refused, and the user is told the identifier is not valid
- **AND** the chat holds no new message, and the assistant was not asked

### Requirement: CHAT-R14 — Sending a message again answers with the stored reply
Source: #100

WHEN the user sends again, in the same chat, a message with the identifier and the
content of one the assistant already answered, the system SHALL NOT ask the assistant
again, SHALL NOT store a second message, and SHALL answer with the stored reply. WHEN
the message is stored without a reply, because answering it failed, the system SHALL ask
the assistant to answer it, without storing it a second time. WHILE the assistant is
still answering the first send, the system SHALL keep a single reply, and SHALL refuse
as a conflict the send that does not get it.

#### Scenario: the same message sent twice
- **GIVEN** the user sent "How do I create a route?" under an identifier, and got a reply
- **WHEN** the user sends the same message under the same identifier
- **THEN** the user gets the same reply, and the assistant was not asked again
- **AND** the chat still holds that question once, then its reply

#### Scenario: sent again after a failure
- **GIVEN** the user sent "How do I create a route?" under an identifier, and the assistant could not answer
- **WHEN** the user sends the same message under the same identifier
- **THEN** the user gets the reply of the assistant
- **AND** the chat holds that question once, then its reply

#### Scenario: sent again while it is being answered
- **GIVEN** the user sent "How do I create a route?" under an identifier, and the assistant is answering it
- **WHEN** the user sends the same message under the same identifier
- **THEN** one of the two sends gets the reply, and the other is refused as a conflict
- **AND** the chat holds that question once, then a single reply

### Requirement: CHAT-R15 — An identifier names one message of a chat
Source: #100

IF the user sends, in a chat, a message under an identifier that another message of that
chat already has, with another content or as a reply of the assistant, THEN the system
SHALL refuse it as a conflict, SHALL store nothing and SHALL NOT ask the assistant. An
identifier used in another chat SHALL NOT prevent its use in this one.

#### Scenario: same identifier, other content
- **GIVEN** the user sent "How do I create a route?" under an identifier
- **WHEN** the user sends "How do I cache a page?" under that identifier, in the same chat
- **THEN** the message is refused as a conflict
- **AND** the chat holds no new message, and the assistant was not asked

#### Scenario: identifier of a reply
- **GIVEN** a chat holding a reply of the assistant
- **WHEN** the user sends a message under the identifier of that reply
- **THEN** the message is refused as a conflict
- **AND** the chat holds no new message, and the assistant was not asked

#### Scenario: identifier used in another chat
- **GIVEN** a message of the user in a chat, under an identifier
- **WHEN** the user sends a message under that identifier in another of their chats
- **THEN** the user gets the reply of the assistant, and the message is stored in that chat

### Requirement: CHAT-R16 — Messages are listed in the order they were received, dated by the system
Source: #100

The system SHALL list the messages of a chat in the order it received them, and SHALL
date each one by its own clock when it receives or writes it, whatever time its
identifier holds.

#### Scenario: an identifier from a device whose clock is wrong
- **GIVEN** a chat of the user
- **WHEN** the user sends, at 9:00, a message under a UUID version 7 dated 2020
- **THEN** the chat lists that message dated 9:00, followed by its reply

### Requirement: CHAT-R17 — The owner reads a chat on its own
Source: #102

WHEN the owner of a chat reads it, the system SHALL show it on its own, with what the
list shows of it: its title, when it was created, when it was last changed, and when it
was pinned. The address the system gives when the chat is created SHALL lead to it. IF
a user reads a chat they do not own, or one that does not exist, THEN the system SHALL
answer the same way in both cases, as if the chat did not exist.

#### Scenario: reading a chat
- **GIVEN** a chat of the user, titled "Routing", created at 9:00 and pinned at 10:00
- **WHEN** the user reads it
- **THEN** they see the chat titled "Routing", created at 9:00, pinned at 10:00

#### Scenario: following the address given at creation
- **GIVEN** the user created a chat titled "Routing"
- **WHEN** the user reads the chat at the address the creation gave
- **THEN** they see the chat titled "Routing"

#### Scenario: a chat of another user, or none
- **GIVEN** a chat of Alice
- **WHEN** Bob reads it, then reads a chat that does not exist
- **THEN** both answers are the same, and show nothing of Alice's chat

### Requirement: CHAT-R18 — A chat created without a title is titled "New chat"
Source: #92, PR #96

WHEN the user creates a chat without a title, the system SHALL title it "New chat".

#### Scenario: no title
- **GIVEN** no chat
- **WHEN** the user creates a chat without a title
- **THEN** the chat is titled "New chat"

### Requirement: CHAT-R19 — The chats of the user are listed by page, newest first
Source: #23, PR #40, #81, PR #83, ADR-0003

WHEN the user lists their chats, the system SHALL list only their own, by pages of 20
chats or of the size they ask, from 1 to 100, the newest first by the time its
identifier holds, and SHALL give with each page the cursor of the following one, or none
after the last page. WHEN the user sends that cursor back, the system SHALL list the
page that follows it. IF the size is out of bounds, the cursor is not a UUID, or the
choice between pinned and other chats is neither "true" nor "false", THEN the system
SHALL refuse the listing and say why.

#### Scenario: two pages
- **GIVEN** three chats of the user, under identifiers generated at 9:00, 10:00 and 11:00
- **WHEN** the user lists their chats by pages of two
- **THEN** the first page holds the chats of 11:00 and 10:00, with a cursor
- **WHEN** the user sends that cursor back
- **THEN** the page holds the chat of 9:00, with no cursor

#### Scenario: chats of another user
- **GIVEN** a chat of Alice
- **WHEN** Bob lists his chats
- **THEN** Alice's chat is not listed

#### Scenario: page size out of bounds
- **GIVEN** chats of the user
- **WHEN** the user lists them by pages of 101
- **THEN** the listing is refused, and the user is told why

### Requirement: CHAT-R20 — Deleting a chat deletes its messages
Source: #24, PR #61

WHEN the owner of a chat deletes it, the system SHALL delete the chat and its messages,
and SHALL no longer list it.

#### Scenario: deleting a chat
- **GIVEN** a chat of the user holding a question and its reply
- **WHEN** the user deletes it
- **THEN** the chat is no longer listed, and reading its messages answers that it does not exist

### Requirement: CHAT-R21 — Only the owner reads the messages of a chat
Source: #23, PR #40

WHEN the owner of a chat lists its messages, the system SHALL list the questions of the
user and the replies of the assistant, each with its identifier, its author, its text,
its date and, for a reply, the documentation pages it comes from; the searches the
assistant made to answer SHALL NOT be listed. IF a user lists the messages of a chat they
do not own, or of one that does not exist, THEN the system SHALL answer as if the chat
did not exist.

#### Scenario: a question and its reply
- **GIVEN** a chat where the user asked "How do I create a route?" and the assistant replied citing the routing page
- **WHEN** the user lists its messages
- **THEN** they see the question, then the reply with the routing page as its source

#### Scenario: chat of another user
- **GIVEN** a chat of Alice holding messages
- **WHEN** Bob lists its messages
- **THEN** Bob is told the chat does not exist

### Requirement: CHAT-R22 — A message holds text, up to 4000 characters
Source: #9, PR #13

IF the user sends a message that is empty, made of spaces only, or longer than 4000
characters, THEN the system SHALL refuse it and say why, SHALL store nothing and SHALL
NOT ask the assistant.

#### Scenario: blank message
- **GIVEN** a chat of the user
- **WHEN** the user sends a message made of spaces only
- **THEN** the message is refused, and the assistant was not asked

### Requirement: CHAT-R23 — The assistant answers from the documentation and cites its sections
Source: #9, PR #13, #128, PR #130, #157, #160, #168

WHEN the user sends a message, the system SHALL have the assistant search the version of
the documentation the user names, written "major.minor", in the message or else earlier
in the chat, the last one named when there are several, or else the latest indexed
version, the highest version holding chunks, at most five chunks a search, optionally in
one component, and answer from the chunks found, in the language of the user. The system
SHALL give with the reply the documentation sections it comes from, each with its title,
"<page> > <section>", or the page title alone when its address has no anchor, and its
address, each address once. WHEN no chunk matches, the system SHALL tell the assistant
which version it searched.

#### Scenario: a question about routes
- **GIVEN** the documentation of 8.2 is indexed
- **WHEN** the user asks "How do I create a route?"
- **THEN** the reply comes with each routing section it used as a source, such as "Routing > Creating Routes" at `https://symfony.com/doc/8.2/routing.html#creating-routes`, each once, whatever the number of its chunks used

#### Scenario: several versions indexed
- **GIVEN** the documentation of 8.1 and of 8.2 is indexed
- **WHEN** the user asks "How do I create a route?"
- **THEN** the assistant searches 8.2, and the sources are sections of the routing page of 8.2

#### Scenario: a question about another version
- **GIVEN** the documentation of 8.1 and of 8.2 is indexed
- **WHEN** the user asks "How do I create a route in Symfony 8.1?"
- **THEN** the assistant searches 8.1, and the sources are sections of the routing page of 8.1

#### Scenario: a follow-up question keeps the version
- **GIVEN** the documentation of 8.1 and of 8.2 is indexed, and a chat where the user asked how to create a route in Symfony 8.1
- **WHEN** the user asks "And with attributes?"
- **THEN** the assistant searches 8.1

#### Scenario: a follow-up question names another version
- **GIVEN** the documentation of 8.1 and of 8.2 is indexed, and a chat where the user asked how to create a route in Symfony 8.1
- **WHEN** the user asks "And in 8.2?"
- **THEN** the assistant searches 8.2

### Requirement: CHAT-R24 — The assistant searches at most twice per answer
Source: #16, PR #19, #30, PR #31, #157

WHEN the assistant asks for a third search to answer a message, the system SHALL deny it
and tell the assistant to answer from the chunks it already has, or to say that the
documentation does not cover the question. IF the assistant still calls tools more than
four times, THEN the system SHALL answer the user with a reply without text instead of
failing.

#### Scenario: a third search
- **GIVEN** the assistant searched twice to answer a message
- **WHEN** it asks for a third search
- **THEN** the search is denied, and the assistant answers from the chunks it has

#### Scenario: too many tool calls
- **GIVEN** the assistant keeps calling tools
- **WHEN** it calls them more than four times
- **THEN** the user gets a reply without text

### Requirement: CHAT-R25 — A rate-limited assistant is reported as unavailable for now
Source: #17, PR #20

IF the language model refuses to answer because too many requests were sent, THEN the
system SHALL tell the user that the assistant is unavailable for now, as a refusal for
too many requests, rather than as a failure of the system.

#### Scenario: rate-limited language model
- **GIVEN** the language model rate-limits the system
- **WHEN** the user sends a message
- **THEN** the user is told there were too many requests, and that the assistant is unavailable for now

### Requirement: CHAT-R26 — The assistant answers in the context of the chat
Source: #12, PR #33, #34, PR #35

WHEN the user sends a message in a chat, the system SHALL give the assistant the
previous questions and replies of that chat, without the searches made for them. WHEN
they hold more than 20 messages with the new one, the system SHALL give only the last
ones, at most 10 with the new one, starting with a question of the user.

#### Scenario: a follow-up question
- **GIVEN** a chat where the user asked about routes and got a reply
- **WHEN** the user asks "And with attributes?"
- **THEN** the assistant is given the question about routes and its reply before the new question

#### Scenario: a long chat
- **GIVEN** a chat holding 11 questions, each with its reply
- **WHEN** the user sends a twelfth question
- **THEN** the assistant is given only the last 4 questions with their replies, then the new question

### Requirement: CHAT-R27 — A vague question makes the assistant ask which component is meant
Source: #18, PR #63, #157

WHEN the chunks found for a question belong to several distinct components and neither
the question nor the previous messages say which one is meant, the system SHALL have the
assistant list those components, one short line each, in the language of the user, and
end its reply with a question asking which one to detail. WHEN the user has chosen, the
assistant SHALL answer from the documentation of that component.

#### Scenario: a question that fits several components
- **GIVEN** chunks of Messenger and of Scheduler match "How do I run a task in the background?"
- **WHEN** the user asks it in a new chat
- **THEN** the reply lists Messenger and Scheduler, one line each, and ends asking which one to detail

### Requirement: CHAT-R28 — The assistant is told when the index is empty
Source: #157

WHEN the assistant searches and no version of the documentation is indexed, the system
SHALL tell it that the documentation index is empty, and SHALL search nothing.

#### Scenario: nothing indexed
- **GIVEN** an index holding no chunk
- **WHEN** the user asks "How do I create a route?"
- **THEN** the assistant is told the documentation index is empty, and nothing is searched

### Requirement: CHAT-R30 — A version that is not indexed makes the assistant answer from its own knowledge
Source: #160, #165

WHEN the assistant searches a version that holds no chunk while others do, the system
SHALL search nothing, and SHALL tell the assistant that this version is not indexed, name
the indexed versions, highest first, and tell it to find the answer by its own means,
saying that the answer does not come from the indexed documentation. The assistant SHALL
then answer from its own knowledge of that version, saying first that the answer does not
come from the indexed documentation, and the reply SHALL come with no source.

#### Scenario: a question about a version that is not indexed
- **GIVEN** the documentation of 8.1 and of 8.2 is indexed, and not that of 7.4
- **WHEN** the user asks "How do I create a route in Symfony 7.4?"
- **THEN** nothing is searched, and the assistant is told that Symfony 7.4 is not indexed, that 8.2 and 8.1 are, and to find the answer by its own means
- **AND** the reply says first that it does not come from the indexed documentation, then answers about routes in 7.4, and comes with no source
