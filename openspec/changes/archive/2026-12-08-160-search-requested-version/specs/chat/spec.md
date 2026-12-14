# Spec Delta

## MODIFIED Requirements

### Requirement: CHAT-R23 — The assistant answers from the documentation and cites its pages
Source: #9, PR #13, #128, PR #130, #157, #160

WHEN the user sends a message, the system SHALL have the assistant search the version of
the documentation the user names, written "major.minor", in the message or else earlier
in the chat, the last one named when there are several, or else the latest indexed
version, the highest version holding chunks, at most five chunks a search, optionally in
one component, and answer from the chunks found, in the language of the user. The system
SHALL give with the reply the documentation pages it comes from, each with its title and
its address, each page once. WHEN no chunk matches, the system SHALL tell the assistant
which version it searched.

#### Scenario: a question about routes
- **GIVEN** the documentation of 8.2 is indexed
- **WHEN** the user asks "How do I create a route?"
- **THEN** the reply comes with the routing page as its source, once, whatever the number of its chunks used

#### Scenario: several versions indexed
- **GIVEN** the documentation of 8.1 and of 8.2 is indexed
- **WHEN** the user asks "How do I create a route?"
- **THEN** the assistant searches 8.2, and the source is the routing page of 8.2

#### Scenario: a question about another version
- **GIVEN** the documentation of 8.1 and of 8.2 is indexed
- **WHEN** the user asks "How do I create a route in Symfony 8.1?"
- **THEN** the assistant searches 8.1, and the source is the routing page of 8.1

#### Scenario: a follow-up question keeps the version
- **GIVEN** the documentation of 8.1 and of 8.2 is indexed, and a chat where the user asked how to create a route in Symfony 8.1
- **WHEN** the user asks "And with attributes?"
- **THEN** the assistant searches 8.1

#### Scenario: a follow-up question names another version
- **GIVEN** the documentation of 8.1 and of 8.2 is indexed, and a chat where the user asked how to create a route in Symfony 8.1
- **WHEN** the user asks "And in 8.2?"
- **THEN** the assistant searches 8.2

## ADDED Requirements

### Requirement: CHAT-R29 — A version that is not indexed makes the assistant ask which indexed one to use
Source: #160

WHEN the assistant searches a version that holds no chunk while others do, the system
SHALL tell it that this version is not indexed, name the indexed versions, highest first,
and SHALL search nothing. The assistant SHALL then reply that the version is not
indexed, name the indexed versions, and end its reply asking which of them to answer
from, without answering from any of them.

#### Scenario: a question about a version that is not indexed
- **GIVEN** the documentation of 8.1 and of 8.2 is indexed, and not that of 7.4
- **WHEN** the user asks "How do I create a route in Symfony 7.4?"
- **THEN** the assistant is told that Symfony 7.4 is not indexed and that 8.2 and 8.1 are, and nothing is searched
- **AND** the reply says that 7.4 is not indexed, names 8.2 and 8.1, ends asking which one to answer from, and comes with no source

#### Scenario: the user picks an indexed version
- **GIVEN** a chat where the assistant said 7.4 is not indexed and asked whether to answer from 8.2 or 8.1
- **WHEN** the user answers "8.2"
- **THEN** the assistant searches the question about routes in 8.2
