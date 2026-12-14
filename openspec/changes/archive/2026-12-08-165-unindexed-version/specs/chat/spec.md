# Spec Delta

## REMOVED Requirements

### Requirement: CHAT-R29 — A version that is not indexed makes the assistant ask which indexed one to use
**Reason**: #165: the assistant no longer asks which indexed version to answer from; it answers by its own means.
**Migration**: CHAT-R30.

## ADDED Requirements

### Requirement: CHAT-R30 — A version that is not indexed makes the assistant answer from its own knowledge
Source: #160, #165

WHEN the assistant searches a version that holds no chunk while others do, the system
SHALL search nothing, and SHALL tell the assistant that this version is not indexed, name
the indexed versions, highest first, and tell it to find the answer by its own means,
saying that the answer does not come from the indexed documentation. The assistant SHALL
then answer from its own knowledge of that version, saying first that the answer does not
come from the indexed documentation, and the reply SHALL come with no source.

#### Scenario: a question about a version that is not indexed
- **GIVEN** the documentation of 8.1 and of 8.2 is indexed, and not that of 7.4
- **WHEN** the user asks "How do I create a route in Symfony 7.4?"
- **THEN** nothing is searched, and the assistant is told that Symfony 7.4 is not indexed, that 8.2 and 8.1 are, and to find the answer by its own means
- **AND** the reply says first that it does not come from the indexed documentation, then answers about routes in 7.4, and comes with no source
