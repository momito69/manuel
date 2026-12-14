# Spec Delta

## MODIFIED Requirements

### Requirement: DOC-R6 — The MCP tool searches one version, optionally one component
Source: #70, PR #113, #128, PR #130, #157, #160, #165, #170

WHEN a client calls `search_documentation` with a question, the system SHALL search it
as DOC-R3 says, in the version the client names, or else in the latest indexed version,
and only in the component it names, as DOC-R4 says, when it names one. The latest indexed
version SHALL be the highest version holding chunks, compared number by number. The tool
SHALL describe its version as a string written "major.minor", such as "8.1", the one the user names, or else the one the project's
`composer.lock` installs, to leave out otherwise, and as defaulting to the latest indexed
version. The system SHALL take a version given as a number as that number written out,
followed by ".0" when it is whole. The system SHALL return at most five chunks, or at
most fifteen when the client asks for a broad search. The tool SHALL describe its scope as
`precise` by default, to look up one name, option or behaviour, and `broad` to survey a
topic or list everything that exists. IF the
question is missing, empty or longer than 1000 characters, the version is a string not
written "major.minor", the component is not a valid name, or the scope is neither
`precise` nor `broad`, THEN the system SHALL refuse the call as invalid and search nothing.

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

#### Scenario: precise search by default
- **GIVEN** an index of 8.2 with twenty chunks close to "service attributes"
- **WHEN** a client searches "service attributes" without a scope, or with the scope `precise`
- **THEN** at most five chunks are returned

#### Scenario: broad search
- **GIVEN** an index of 8.2 with twenty chunks close to "service attributes"
- **WHEN** a client searches "service attributes" with the scope `broad`
- **THEN** at most fifteen chunks are returned, each still close enough as DOC-R7 says

#### Scenario: invalid arguments
- **GIVEN** an index of 8.1
- **WHEN** a client searches with the version "latest" or "8", with the component "Messenger" or "../security", or with the scope "wide" or 15
- **THEN** the call is refused as invalid, and nothing is searched
