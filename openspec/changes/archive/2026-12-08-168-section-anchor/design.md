# Design

## Context

See proposal.md for the motivation.

`RstDocumentationChunker` reads each page through `RstLoader` (symfony/ai-store), which
yields one document per section, in page order, titled with its heading. A section longer
than 15 000 characters is cut into several documents that share a `parent_id` in their
metadata. Text before the first heading has an empty title and is already skipped. The
chunker builds the address from the file path alone.

The assistant's `DocumentationSearchTool` adds one source per chunk, named after the page
title, with the chunk's address as its reference; `SourceMapper` keeps the first source
of each reference. Since all chunks of a page share one address today, that is what
makes each page appear once.

## Goals / Non-Goals

**Goals:**

- The anchor matches the id symfony.com gives the heading, for every heading
  `RstLoader` recognizes.

**Non-Goals:**

- Rewriting the sources of messages already stored.
- Parsing RST markup in titles beyond what the anchor rule strips.

## Decisions

### The chunker computes the anchor

The anchor is part of the address, which the chunker already builds; it stays in
`Infrastructure/Chunker`. For each page the chunker keeps a count per anchor:

- a document starts a new heading when it has no `parent_id`, or a `parent_id` other than
  the previous document's; the parts of a long section reuse the address of their heading;
- the first heading of a page counts like the others (a later section with the page's
  title gets `-1`), but its address has no anchor;
- the anchor is `trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($title)), '-')`, then
  `-n` when the anchor already appeared `n` times on the page.

Alternative rejected: parsing the RST file a second time to list its headings. It would
duplicate `RstLoader`'s heading detection and could disagree with it.

If a title yields an empty anchor (a title made only of symbols), it does not count as
an occurrence and the chunk keeps the plain page address.

### The assistant cites sections

`DocumentationSearchTool` names each source "<page> > <section>", or the page title
alone when the address has no anchor (the first section of a page), which
`DocumentationChunk::hasAnchor()` tells so that Chat does not parse the address itself.
A section whose title yields no anchor shares the page's address, so it merges with the
first section into one source. `SourceMapper` keeps
deduplicating by address, which now means one source per section. Nothing changes in the
`Source` model nor in the HTTP output.

### Reindexing

The address is stored in the chunk's metadata; no schema change. `app:documentation:index`
replaces a version's chunks in one transaction, so 8.1 and 8.2 are reindexed after the
deploy, locally and in production, as `docs/deployment.md` describes.

## Risks / Trade-offs

- [A heading that `RstLoader` misses or adds shifts the `-n` suffix of the next repeated
  title] → the ticket checked 757 headings of seven 8.2 pages against symfony.com with no
  difference; a wrong suffix still leads to the right page.
- [Before reindexing, production cites page addresses] → harmless: the old addresses still
  work.
- [More sources under a reply when several sections of one page are used] → accepted:
  each points where the answer comes from.

## Migration Plan

Deploy, then run `app:documentation:index 8.2` and `app:documentation:index 8.1` in
production. Rollback: revert, then reindex both versions again.
