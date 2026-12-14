# Spec Delta

## RENAMED Requirements

- FROM: `### Requirement: DOC-R1 — Indexing a version replaces its excerpts`
- TO: `### Requirement: DOC-R1 — Indexing a version replaces its chunks`

- FROM: `### Requirement: DOC-R2 — An excerpt names its page, its section and its address`
- TO: `### Requirement: DOC-R2 — A chunk names its page, its section and its address`

- FROM: `### Requirement: DOC-R3 — A search returns the closest excerpts of one version`
- TO: `### Requirement: DOC-R3 — A search returns the closest chunks of one version`

- FROM: `### Requirement: DOC-R7 — The MCP tool returns only excerpts close to the question`
- TO: `### Requirement: DOC-R7 — The MCP tool returns only chunks close to the question`

- FROM: `### Requirement: DOC-R8 — Each excerpt shows its page, its address and its distance`
- TO: `### Requirement: DOC-R8 — Each chunk shows its page, its address and its distance`

## MODIFIED Requirements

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
Source: #8, PR #10, #157

The system SHALL keep with each chunk the title of its page, which is the title of the
first section of that page, the title of its section, and the address of its page on
symfony.com for its version, `https://symfony.com/doc/<version>/<page>.html`.

#### Scenario: a section of the routing page
- **GIVEN** the page `routing.rst` of 8.1, titled "Routing", with a section "Creating Routes"
- **WHEN** it is indexed
- **THEN** its chunk is titled "Routing > Creating Routes", at `https://symfony.com/doc/8.1/routing.html`

### Requirement: DOC-R3 — A search returns the closest chunks of one version
Source: #7, #9, PR #13, PR #15, PR #113, #157

WHEN a question is searched in a version, the system SHALL return the chunks of that
version only, the closest to the question first, each with its distance to the question,
the lower the closer. The system SHALL leave the word "Symfony" out of the question it
searches with, unless the question holds nothing else.

#### Scenario: two versions indexed
- **GIVEN** chunks of 7.4 and of 8.1 about routes
- **WHEN** "How do I create a route?" is searched in 7.4
- **THEN** only chunks of 7.4 are returned, the closest first

#### Scenario: the word Symfony
- **GIVEN** an index of 8.1
- **WHEN** "Symfony routing" is searched
- **THEN** the chunks are those of "routing"

### Requirement: DOC-R4 — A search can be restricted to one component
Source: #128, PR #130, #157

WHEN a search names a component or a topic, the system SHALL return only the chunks of
its pages: the page named after it and the pages of the folder named after it, at the
root of the documentation and under `components/`, named in the singular or the plural.
The name of a component SHALL start with a lowercase letter, followed by lowercase
letters, digits or underscores.

#### Scenario: the messenger pages
- **GIVEN** chunks of `messenger.rst`, `messenger/custom-transport.rst`, `components/messenger.rst` and `routing.rst`
- **WHEN** a question is searched in the component "messenger"
- **THEN** only the chunks of the three messenger pages can be returned

#### Scenario: a page named in the plural
- **GIVEN** chunks of `forms.rst` and of `form/without_class.rst`
- **WHEN** a question is searched in the component "form"
- **THEN** the chunks of both pages can be returned

#### Scenario: an underscore in the name
- **GIVEN** chunks of `service_container.rst` and of `serviceXcontainer.rst`
- **WHEN** a question is searched in the component "service_container"
- **THEN** only the chunks of `service_container.rst` can be returned

### Requirement: DOC-R6 — The MCP tool searches one version, optionally one component
Source: #70, PR #113, #128, PR #130, #157

WHEN a client calls `search_documentation` with a question, the system SHALL search it
as DOC-R3 says, in the version the client names, or else in the latest indexed version,
and only in the component it names, as DOC-R4 says, when it names one. The latest indexed
version SHALL be the highest version holding chunks, compared number by number. The tool
SHALL describe its version as defaulting to the latest indexed version. The system SHALL
return at most five chunks. IF the question is missing, empty or longer than 1000
characters, the version is not written "major.minor", or the component is not a valid
name, THEN the system SHALL refuse the call as invalid and search nothing.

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
Source: #70, PR #113, #120, PR #121, #157

The system SHALL return each chunk found by `search_documentation` as a title made of
the title of its page and of its section, the address of its page, its distance to the
question with three decimals, then its text, and SHALL separate the chunks with a
horizontal rule.

#### Scenario: one excerpt
- **GIVEN** the section "Creating Routes" of the page "Routing" of 8.1, at 0.2 from the question
- **WHEN** a client searches the question
- **THEN** the result reads "## Routing > Creating Routes", then "URL: https://symfony.com/doc/8.1/routing.html", then "Distance: 0.200", then the text of the section

### Requirement: DOC-R9 — When nothing matches, the MCP tool says what to do next
Source: #124, PR #126, #128, PR #130, #157

WHEN `search_documentation` finds no chunk, the system SHALL say so, naming the version
searched, the latest indexed one when the client named none, and SHALL tell the client to
search once more with other keywords in English if the question was badly worded, and
otherwise to say that the documentation does not cover it instead of answering from
memory. WHEN the search was restricted to a component, the system SHALL instead name the
component and tell the client to search again without it, since the documentation may
name it differently.

#### Scenario: nothing matches
- **GIVEN** no chunk of 7.4 close to "How to bake a cake?"
- **WHEN** a client searches it in 7.4
- **THEN** the client is told no chunk of the Symfony 7.4 documentation matches, to search once more with other keywords in English, or else to say the documentation does not cover it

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

## ADDED Requirements

### Requirement: DOC-R11 — The MCP tool reports an empty index
Source: #157

WHEN a client calls `search_documentation` without a version and no version is indexed,
the system SHALL tell it that the documentation index is empty, and SHALL search nothing.

#### Scenario: nothing indexed
- **GIVEN** an index holding no chunk
- **WHEN** a client searches "How do I create a route?" without a version
- **THEN** the client is told the documentation index is empty, and nothing is searched
