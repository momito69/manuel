# Documentation Specification

## Purpose

The index of the official Symfony documentation, how it is searched, and the
MCP server that lets other assistants search it.

## Requirements

### Requirement: DOC-R1 — Indexing a version replaces its chunks
Source: #7, #8, PR #10, #14, #157

WHEN the operator indexes a Symfony version, named "major.minor" like the branches of
symfony-docs, the system SHALL download that branch of the documentation, split each page
into its sections, replace every chunk of that version with them, leave the chunks of the
other versions as they are, and tell how many chunks it indexed. The system SHALL leave out
the files under a folder whose name starts with "_", the sections without a title and the
sections without text. IF no version is given, or the version is not written "major.minor",
THEN the system SHALL refuse it and index nothing. IF symfony-docs has no branch for the
version, THEN the system SHALL fail and leave the index as it was.

#### Scenario: indexing a version
- **GIVEN** an index holding chunks of 7.4 and of 8.1
- **WHEN** the operator indexes 8.1
- **THEN** the chunks of 8.1 are those of the current 8.1 branch, and the operator is told how many
- **AND** the chunks of 7.4 are still there

#### Scenario: unknown version
- **GIVEN** an index holding chunks of 8.1
- **WHEN** the operator indexes 9.9, which symfony-docs does not have
- **THEN** the indexing fails
- **AND** the chunks of 8.1 are still there

#### Scenario: version that is not "major.minor"
- **GIVEN** any index
- **WHEN** the operator indexes "latest"
- **THEN** the version is refused, and nothing is downloaded nor indexed

#### Scenario: no version
- **GIVEN** any index
- **WHEN** the operator indexes without naming a version
- **THEN** the indexing is refused, and nothing is downloaded nor indexed

### Requirement: DOC-R2 — A chunk names its page, its section and its address
Source: #8, PR #10, #157, #168

The system SHALL keep with each chunk the title of its page, which is the title of the
first section of that page, the title of its section, and the address of its section on
symfony.com for its version: `https://symfony.com/doc/<version>/<page>.html` for the
first section of a page, followed by `#<anchor>` for the others, the anchor being the
one DOC-R13 gives, if any.

#### Scenario: a section of the routing page
- **GIVEN** the page `routing.rst` of 8.1, titled "Routing", with a section "Creating Routes"
- **WHEN** it is indexed
- **THEN** its chunk is titled "Routing > Creating Routes", at `https://symfony.com/doc/8.1/routing.html#creating-routes`

#### Scenario: the first section of a page
- **GIVEN** the page `routing.rst` of 8.1, titled "Routing"
- **WHEN** it is indexed
- **THEN** the chunk of its first section is at `https://symfony.com/doc/8.1/routing.html`, with no anchor

### Requirement: DOC-R3 — A search returns the closest chunks of one version
Source: #7, #9, PR #13, PR #15, PR #113, #157, #159

WHEN a question is searched in a version, the system SHALL return the chunks of that
version only, the closest to the question first, each with its distance to the question,
the lower the closer. The chunks of the other indexed versions SHALL NOT change which
chunks are returned nor their order. The system SHALL leave the word "Symfony" out of the
question it searches with, unless the question holds nothing else.

#### Scenario: two versions indexed
- **GIVEN** chunks of 7.4 and of 8.1 about routes
- **WHEN** "How do I create a route?" is searched in 7.4
- **THEN** only chunks of 7.4 are returned, the closest first

#### Scenario: another version closer to the question
- **GIVEN** an index of 7.4, and of 8.0 whose chunks are all closer to the question than those of 7.4
- **WHEN** "How do I create a route?" is searched in 7.4
- **THEN** the same chunks of 7.4 are returned, in the same order, as with 7.4 indexed alone

#### Scenario: the word Symfony
- **GIVEN** an index of 8.1
- **WHEN** "Symfony routing" is searched
- **THEN** the chunks are those of "routing"

### Requirement: DOC-R4 — A search can be restricted to one component
Source: #128, PR #130, #157, #159

WHEN a search names a component or a topic, the system SHALL return only the chunks of
its pages: the page named after it and the pages of the folder named after it, at the
root of the documentation and under `components/`, named in the singular or the plural.
The chunks of the other pages SHALL NOT change which chunks are returned nor their order.
The name of a component SHALL start with a lowercase letter, followed by lowercase
letters, digits or underscores.

#### Scenario: the messenger pages
- **GIVEN** chunks of `messenger.rst`, `messenger/custom-transport.rst`, `components/messenger.rst` and `routing.rst`
- **WHEN** a question is searched in the component "messenger"
- **THEN** only the chunks of the three messenger pages can be returned

#### Scenario: other pages closer to the question
- **GIVEN** chunks of `messenger.rst`, and of other pages all closer to the question
- **WHEN** a question is searched in the component "messenger"
- **THEN** the chunks of `messenger.rst` are returned, the closest first

#### Scenario: a page named in the plural
- **GIVEN** chunks of `forms.rst` and of `form/without_class.rst`
- **WHEN** a question is searched in the component "form"
- **THEN** the chunks of both pages can be returned

#### Scenario: an underscore in the name
- **GIVEN** chunks of `service_container.rst` and of `serviceXcontainer.rst`
- **WHEN** a question is searched in the component "service_container"
- **THEN** only the chunks of `service_container.rst` can be returned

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

### Requirement: DOC-R7 — The MCP tool returns only chunks close to the question
Source: #120, PR #121, #123, PR #125, #157

The system SHALL leave out of the result of `search_documentation` every chunk farther
than 0.35 from the question, and every chunk farther than the closest one by more than
0.05.

#### Scenario: excerpts beyond the threshold
- **GIVEN** chunks at 0.20, 0.24 and 0.40 from the question
- **WHEN** a client searches it
- **THEN** the chunks at 0.20 and 0.24 are returned, and the one at 0.40 is not

#### Scenario: excerpts far from the closest one
- **GIVEN** chunks at 0.20, 0.24 and 0.30 from the question
- **WHEN** a client searches it
- **THEN** the chunks at 0.20 and 0.24 are returned, and the one at 0.30 is not

### Requirement: DOC-R8 — Each chunk shows its page, its address and its distance
Source: #70, PR #113, #120, PR #121, #157, #168

The system SHALL return each chunk found by `search_documentation` as a title made of
the title of its page and of its section, the address of its section, its distance to
the question with three decimals, then its text, and SHALL separate the chunks with a
horizontal rule.

#### Scenario: one excerpt
- **GIVEN** the section "Creating Routes" of the page "Routing" of 8.1, at 0.2 from the question
- **WHEN** a client searches the question
- **THEN** the result reads "## Routing > Creating Routes", then "URL: https://symfony.com/doc/8.1/routing.html#creating-routes", then "Distance: 0.200", then the text of the section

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

### Requirement: DOC-R10 — The operator measures how well the search ranks the expected pages
Source: #120, PR #121, #157

WHEN the operator evaluates the search with a YAML file of questions, each with the pages
expected to answer it, or none for a question the documentation does not cover, the
system SHALL search each question in the version given, or else in the latest indexed
version, among a number of chunks given, from 5 to 20 and 10 by default, and SHALL show
for each question the rank and the distance of the first expected page found, and the
distance of the closest chunk. The system SHALL then name the version searched and sum up
how many expected pages were
found in the first five chunks and among all of them, the distance of the farthest
expected page found in the first five, and the distance of the closest chunk to a question
the documentation does not cover. WHEN the operator gives a distance, the system SHALL
also tell how many expected pages it would keep, and for how many uncovered questions it
would keep no chunk. IF the file is not a list of at least one question, or a question is
blank or longer than 1000 characters, THEN the system SHALL say why and search nothing.
IF no version is given and no version is indexed, THEN the system SHALL fail, saying the
documentation index is empty.

#### Scenario: evaluating with a distance
- **GIVEN** a file with a question expecting `routing.rst` and a question the documentation does not cover
- **WHEN** the operator evaluates it with the distance 0.35
- **THEN** the rank of `routing.rst` and the distances are shown for each question
- **AND** the summary tells whether the expected page is kept up to 0.35, and whether the uncovered question gets no chunk

#### Scenario: invalid file
- **GIVEN** a file holding a question with a blank text
- **WHEN** the operator evaluates it
- **THEN** the operator is told which question is invalid, and nothing is searched

#### Scenario: default version
- **GIVEN** an index of 8.1 and of 8.2
- **WHEN** the operator evaluates a file without naming a version
- **THEN** the questions are searched in 8.2

#### Scenario: empty index
- **GIVEN** an index holding no chunk
- **WHEN** the operator evaluates a file without naming a version
- **THEN** the evaluation fails, saying the documentation index is empty, and nothing is searched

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

### Requirement: DOC-R13 — A section's anchor is the one symfony.com gives its heading
Source: #168

The anchor of a section SHALL be its title lowercased, every run of characters other
than `a-z0-9` replaced by one `-`, trimmed of `-`. WHEN that anchor already appeared on
the page, counting every heading of the page in page order, the system SHALL add `-1` at
its second occurrence, `-2` at its third, and so on. A title that leaves no anchor SHALL
not count as an occurrence, and its section SHALL be at the address of its page. The
parts of a section too long for one chunk SHALL share its address.

#### Scenario: a title with code
- **GIVEN** a section titled "Mapping the Request Payload with ``#[MapRequestPayload]``"
- **WHEN** it is indexed
- **THEN** its anchor is `mapping-the-request-payload-with-maprequestpayload`

#### Scenario: a title that repeats on a page
- **GIVEN** a page with two sections titled "enabled", in that order
- **WHEN** it is indexed
- **THEN** the first is at the anchor `enabled`, the second at `enabled-1`

#### Scenario: a title with no letter nor digit
- **GIVEN** a section titled "``->``" that is not the first of its page
- **WHEN** it is indexed
- **THEN** it is at the address of its page, with no anchor

#### Scenario: a section split in parts
- **GIVEN** a section too long for one chunk
- **WHEN** it is indexed
- **THEN** every part of it is at the same address
