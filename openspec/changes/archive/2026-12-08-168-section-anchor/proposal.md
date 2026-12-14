# Proposal

## Why

A source points at the whole page, not at the section its chunk comes from (#168). Asking
how to generate a URL cites `https://symfony.com/doc/8.2/routing.html`, and the reader has
to find "Generating URLs in Services" in a long page. Each chunk already knows its section
title, and symfony.com gives each heading an id derived from it.

## What Changes

- The address of a chunk ends with the anchor of its section, as symfony.com builds it:
  `routing.html#generating-urls-in-services`. The first section of a page keeps the plain
  page address.
- The anchor is the section title lowercased, every run of characters other than `a-z0-9`
  turned into one `-`, trimmed of `-`. A title that repeats on a page gets `-1`, `-2`...
  from its second occurrence, counted over every heading of the page in page order.
- The MCP tool and the assistant show that address with each chunk.
- The app lists one source per section cited, titled "Page > Section" (the page title
  alone for the first section), at the section's address, each section once. Several
  sections of one page are no longer merged into one source.
- The indexed versions (8.1, 8.2) are reindexed so the stored addresses carry the anchor.

Out of scope: messages already stored keep the sources they were answered with.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

- `documentation`: DOC-R2 (the address of a chunk carries the anchor of its section),
  DOC-R8 (the address shown with each chunk is the section's), DOC-R13 added (how the
  anchor is built, as symfony.com does).
- `chat`: CHAT-R23 (one source per section cited, titled with its page and section).

## Impact

- `src/Documentation/Infrastructure/Chunker/RstDocumentationChunker.php`: the anchor of
  each section.
- `src/Chat/Infrastructure/Tool/DocumentationSearchTool.php`: the title of a source.
- Their tests, and the fixture docs of the chunker test.
- The index of 8.1 and 8.2, locally and in production.
- The app (`manuel-app`) shows longer source titles; its API contract is unchanged.
