# Spec Delta

## RENAMED Requirements

- FROM: `### Requirement: CHAT-R23 — The assistant answers from the documentation and cites its pages`
- TO: `### Requirement: CHAT-R23 — The assistant answers from the documentation and cites its sections`

## MODIFIED Requirements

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
