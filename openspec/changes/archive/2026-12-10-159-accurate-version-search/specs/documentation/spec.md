# Spec Delta

## MODIFIED Requirements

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
