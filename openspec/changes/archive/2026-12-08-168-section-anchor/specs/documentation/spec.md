# Spec Delta

## MODIFIED Requirements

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

## ADDED Requirements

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
