# Spec Delta

## MODIFIED Requirements

### Requirement: DOC-R5 — The MCP server presents itself as Manuel
Source: #70, PR #113, #116, PR #117, #118, PR #119, #127, #160, #165

The system SHALL serve an MCP server over the standard input and output, named "Manuel",
with the Manuel logo as its icon, a PNG of 128 by 128 pixels, and with instructions
telling the client to answer from memory the stable concepts and general questions about
Symfony, to always search the official Symfony documentation for what depends on the
version or must be exact (attribute, option and configuration key names, method
signatures, features of Symfony 8.x, code to copy, any answer naming a precise class or
option), to search when in doubt, to search the version the user names, or else the one
the project's `composer.lock` installs, otherwise to leave the version out, to find the
answer by its own means when a search says the version asked is not indexed, saying that
the answer does not come from the indexed documentation, never presenting the chunks of
another version as the answer for it, and to cite the address of the pages it relies
on. The server SHALL offer one tool, `search_documentation`, marked as only reading and
as working on a closed set of data.

#### Scenario: a client connects
- **GIVEN** an MCP client
- **WHEN** it starts the server and initializes the session
- **THEN** it is told the server is named "Manuel", with its icon and its instructions
- **AND** the instructions tell it to answer general questions from memory and to search for exact or version-dependent ones
- **AND** the instructions tell it to search the version the user names, or else the one the project's `composer.lock` installs, and otherwise to leave the version out
- **AND** the instructions tell it, when a version is not indexed, to find the answer by its own means, saying it does not come from the indexed documentation, and never present another version's chunks as the answer for it
- **AND** the tools it lists are `search_documentation` only, read-only and closed-world

### Requirement: DOC-R6 — The MCP tool searches one version, optionally one component
Source: #70, PR #113, #128, PR #130, #157, #160, #165

WHEN a client calls `search_documentation` with a question, the system SHALL search it
as DOC-R3 says, in the version the client names, or else in the latest indexed version,
and only in the component it names, as DOC-R4 says, when it names one. The latest indexed
version SHALL be the highest version holding chunks, compared number by number. The tool
SHALL describe its version as a string written "major.minor", such as "8.1", the one the user names, or else the one the project's
`composer.lock` installs, to leave out otherwise, and as defaulting to the latest indexed
version. The system SHALL take a version given as a number as that number written out,
followed by ".0" when it is whole. The system SHALL return at most five chunks. IF the
question is missing, empty or longer than 1000 characters, the version is a string not
written "major.minor", or the component is not a valid name, THEN the system SHALL refuse
the call as invalid and search nothing.

#### Scenario: default version
- **GIVEN** an index of 8.1 and of 8.2
- **WHEN** a client searches "How do I create a route?" without a version, or with the version null
- **THEN** the chunks come from 8.2

#### Scenario: version given as a number
- **GIVEN** an index of 8.0 and of 8.1
- **WHEN** a client searches "How do I create a route?" with the number 8.1, or with the number 8
- **THEN** the chunks come from 8.1, or from 8.0

#### Scenario: version passed by Claude Code
- **GIVEN** Claude Code as MCP client, and an index of 8.1 and of 8.2
- **WHEN** the user asks about Symfony 7.2 and the model searches with the version "7.2"
- **THEN** the server takes it as the version 7.2 and answers that it is not indexed

#### Scenario: versions compared number by number
- **GIVEN** an index of 8.9 and of 8.10
- **WHEN** a client searches a question without a version
- **THEN** the chunks come from 8.10

#### Scenario: invalid arguments
- **GIVEN** an index of 8.1
- **WHEN** a client searches with the version "latest" or "8", or with the component "Messenger" or "../security"
- **THEN** the call is refused as invalid, and nothing is searched

### Requirement: DOC-R12 — The MCP tool reports a version that is not indexed
Source: #160, #165

WHEN a client calls `search_documentation` with a version that holds no chunk while
others do, the system SHALL search nothing, and SHALL tell the client that this version
is not indexed, name the indexed versions, highest first, and tell it to find the answer
by its own means, saying that the answer does not come from the indexed documentation.

#### Scenario: a version that is not indexed
- **GIVEN** an index of 8.1 and of 8.2
- **WHEN** a client searches "How do I create a route?" in 7.4
- **THEN** nothing is searched, and the client is told Symfony 7.4 is not indexed, that 8.2 and 8.1 are, and to find the answer by its own means, saying it does not come from the indexed documentation
