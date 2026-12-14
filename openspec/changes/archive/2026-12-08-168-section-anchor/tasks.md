# Tasks

## 1. The chunk address carries the anchor of its section (DOC-R2, DOC-R13)

- [x] 1.1 Add to the fixture docs a page with a title holding code, a title repeated on the page, and a section long enough to be split by `RstLoader`
- [x] 1.2 Make `RstDocumentationChunker` end every section's address but the page's first with `#<anchor>`; verify in `RstDocumentationChunkerTest` a plain title (`components/console.html#installation`), a title with code, and that the first section of a page keeps the plain page address
- [x] 1.3 Add `-n` to an anchor already seen on the page, counting the first heading and not the parts of a split section; verify in `RstDocumentationChunkerTest` the repeated title (`-1`) and that every part of the long section shares one address
- [x] 1.4 Keep the plain page address when a title yields an empty anchor; verify in `RstDocumentationChunkerTest`

## 2. The address of the section is shown and cited (DOC-R8, CHAT-R23)

- [x] 2.1 Verify in `SearchDocumentationToolTest` that a chunk shows its section's address ("URL: https://symfony.com/doc/8.1/routing.html#creating-routes")
- [x] 2.2 Name each source of `DocumentationSearchTool` "<page> > <section>", or the page title alone when the address has no anchor; verify in `DocumentationSearchToolTest` two sections of one page giving two sources, and a page's first section titled with the page alone
- [x] 2.3 Verify in `AiAssistantTest` (or the test of `SourceMapper`) that two chunks of one section give one source
- [x] 2.4 Add `DocumentationChunk::hasAnchor()`, verified in `DocumentationChunkTest`, and use it in `DocumentationSearchTool` instead of reading the address

## 3. Integration

- [x] 3.1 Update `docs/deployment.md`: reindex every version when the way chunks are built changes
- [x] 3.2 Run `composer lint` and the whole PHPUnit suite; both pass
- [x] 3.3 Reindex 8.1 and 8.2 locally with `app:documentation:index <v> --no-debug`; in Claude Code, `search_documentation` "How do I generate a URL in a service?" returns `routing.html#generating-urls-in-services`, and the link opens on that heading on symfony.com
- [x] 3.4 In the app, ask "How do I generate a URL in a service?"; each source is titled "Routing > ..." and opens on its section

## Workflow follow-up

- After the pull request is merged and deployed, reindex 8.2 and 8.1 in production.
- Archive the change with `/openspec-archive-change` and commit the updated specs.
