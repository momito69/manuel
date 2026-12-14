# Spec Delta

## MODIFIED Requirements

### Requirement: DOC-R5 — The MCP server presents itself as Manuel
Source: #70, PR #113, #116, PR #117, #118, PR #119, #127, #160

The system SHALL serve an MCP server over the standard input and output, named "Manuel",
with the Manuel logo as its icon, a PNG of 128 by 128 pixels, and with instructions
telling the client to answer from memory the stable concepts and general questions about
Symfony, to always search the official Symfony documentation for what depends on the
version or must be exact (attribute, option and configuration key names, method
signatures, features of Symfony 8.x, code to copy, any answer naming a precise class or
option), to search when in doubt, to search the version the user names, or else the one
the project's `composer.lock` installs, otherwise to leave the version out, to tell the
user which versions are indexed when a search says the one asked is not, never presenting
the chunks of another version as the answer for it, and to cite the address of the pages it relies
on. The server SHALL offer one tool, `search_documentation`, marked as only reading and
as working on a closed set of data.

#### Scenario: a client connects
- **GIVEN** an MCP client
- **WHEN** it starts the server and initializes the session
- **THEN** it is told the server is named "Manuel", with its icon and its instructions
- **AND** the instructions tell it to answer general questions from memory and to search for exact or version-dependent ones
- **AND** the instructions tell it to search the version the user names, or else the one the project's `composer.lock` installs, and otherwise to leave the version out
- **AND** the instructions tell it, when a version is not indexed, to name the indexed ones and never present another version's chunks as the answer for it
- **AND** the tools it lists are `search_documentation` only, read-only and closed-world

### Requirement: DOC-R6 — The MCP tool searches one version, optionally one component
Source: #70, PR #113, #128, PR #130, #157, #160

WHEN a client calls `search_documentation` with a question, the system SHALL search it
as DOC-R3 says, in the version the client names, or else in the latest indexed version,
and only in the component it names, as DOC-R4 says, when it names one. The latest indexed
version SHALL be the highest version holding chunks, compared number by number. The tool
SHALL describe its version as a string written "major.minor", such as "8.1", the one the user names, or else the one the project's
`composer.lock` installs, to leave out otherwise, and as defaulting to the latest indexed
version. The system SHALL return at most five chunks. IF the question is missing, empty
or longer than 1000 characters, the version is not written "major.minor", or the
component is not a valid name, THEN the system SHALL refuse the call as invalid and
search nothing.

#### Scenario: default version
- **GIVEN** an index of 8.1 and of 8.2
- **WHEN** a client searches "How do I create a route?" without a version
- **THEN** the chunks come from 8.2

#### Scenario: versions compared number by number
- **GIVEN** an index of 8.9 and of 8.10
- **WHEN** a client searches a question without a version
- **THEN** the chunks come from 8.10

#### Scenario: invalid arguments
- **GIVEN** an index of 8.1
- **WHEN** a client searches with the version "latest", or with the component "Messenger" or "../security"
- **THEN** the call is refused as invalid, and nothing is searched

### Requirement: DOC-R9 — When nothing matches, the MCP tool says what to do next
Source: #124, PR #126, #128, PR #130, #157, #160

WHEN `search_documentation` finds no chunk, the system SHALL say so, naming the version
searched, the latest indexed one when the client named none, and SHALL tell the client to
search once more with other keywords in English if the question was badly worded, and
otherwise to say that the documentation does not cover it instead of answering from
memory. WHEN the search was restricted to a component, the system SHALL instead name the
component and tell the client to search again without it, since the documentation may
name it differently.

#### Scenario: nothing matches
- **GIVEN** an index of 8.1, with no chunk close to "How to bake a cake?"
- **WHEN** a client searches it in 8.1
- **THEN** the client is told no chunk of the Symfony 8.1 documentation matches, to search once more with other keywords in English, or else to say the documentation does not cover it

#### Scenario: nothing matches in the latest version
- **GIVEN** an index of 8.1 and of 8.2, with no chunk close to "How to bake a cake?"
- **WHEN** a client searches it without a version
- **THEN** the client is told no chunk of the Symfony 8.2 documentation matches

#### Scenario: nothing matches in a component
- **GIVEN** no chunk of the "messenger" pages close to the question
- **WHEN** a client searches it in the component "messenger"
- **THEN** the client is told no chunk of the "messenger" pages matches, and to search again without the component

### Requirement: DOC-R11 — The MCP tool reports an empty index
Source: #157, #160

WHEN a client calls `search_documentation`, with or without a version, and no version is
indexed, the system SHALL tell it that the documentation index is empty, and SHALL search
nothing.

#### Scenario: nothing indexed
- **GIVEN** an index holding no chunk
- **WHEN** a client searches "How do I create a route?" without a version
- **THEN** the client is told the documentation index is empty, and nothing is searched

#### Scenario: nothing indexed, a version named
- **GIVEN** an index holding no chunk
- **WHEN** a client searches "How do I create a route?" in 8.1
- **THEN** the client is told the documentation index is empty, and nothing is searched

## ADDED Requirements

### Requirement: DOC-R12 — The MCP tool reports a version that is not indexed
Source: #160

WHEN a client calls `search_documentation` with a version that holds no chunk while
others do, the system SHALL tell it that this version is not indexed, name the indexed
versions, highest first, and SHALL search nothing.

#### Scenario: a version that is not indexed
- **GIVEN** an index of 8.1 and of 8.2
- **WHEN** a client searches "How do I create a route?" in 7.4
- **THEN** the client is told Symfony 7.4 is not indexed and that 8.2 and 8.1 are, and nothing is searched
