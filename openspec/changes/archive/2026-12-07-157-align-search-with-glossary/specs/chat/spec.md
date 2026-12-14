# Spec Delta

## MODIFIED Requirements

### Requirement: CHAT-R23 — The assistant answers from the documentation and cites its pages
Source: #9, PR #13, #128, PR #130, #157

WHEN the user sends a message, the system SHALL have the assistant search the latest
indexed version of the documentation, the highest version holding chunks, at most five
chunks a search, optionally in one component, and answer from the chunks found, in the
language of the user. The system SHALL give with the reply the documentation pages it
comes from, each with its title and its address, each page once. WHEN no chunk matches,
the system SHALL tell the assistant which version it searched. IF the user asks about
another version, THEN the assistant SHALL say first that it only has the documentation of
the version it searched.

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
- **THEN** the reply says first that the assistant only has the documentation of 8.2, then answers from it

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

## ADDED Requirements

### Requirement: CHAT-R28 — The assistant is told when the index is empty
Source: #157

WHEN the assistant searches and no version of the documentation is indexed, the system
SHALL tell it that the documentation index is empty, and SHALL search nothing.

#### Scenario: nothing indexed
- **GIVEN** an index holding no chunk
- **WHEN** the user asks "How do I create a route?"
- **THEN** the assistant is told the documentation index is empty, and nothing is searched
