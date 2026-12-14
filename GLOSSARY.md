# Manuel

Manuel answers questions about Symfony from its official documentation, and cites the sections it relies on, in chats and to MCP clients.

## Language

### Chat

**User**:
A person signed in to Manuel, who owns chats.
_Avoid_: Account, customer, member

**Owner**:
The user a chat belongs to.
_Avoid_: Creator, author

**Assistant**:
The author of the replies in a chat.
_Avoid_: Bot, agent, AI, Manuel

**Language model**:
The AI model the assistant relies on to write its searches and its replies.
_Avoid_: LLM, AI, model alone

**Chat**:
A titled sequence of messages between one user and the assistant, owned by that user. A chat may have no message yet.
_Avoid_: Conversation, thread, discussion

**Title**:
The name of a chat, chosen by its owner.
_Avoid_: Name, subject, label

**Last change**:
The moment a chat was last created, renamed, pinned or unpinned.
_Avoid_: Updated at, modification date

**Chat page**:
One slice of the chats of a user, as they are listed.
_Avoid_: Page alone, batch

**Cursor**:
The position in the chats of a user where the next chat page starts.
_Avoid_: Offset, token

**Pinned chat**:
A chat its owner keeps above the others.
_Avoid_: Favorite, starred, bookmarked

**Message**:
One turn of a chat, written either by the user or by the assistant.
_Avoid_: Turn, entry, post

**Question**:
A message written by the user in a chat.
_Avoid_: Prompt, query

**Reply**:
A message written by the assistant in answer to a question.
_Avoid_: Answer, response

**Source**:
A section cited by a reply.
_Avoid_: Reference, citation, link

### Documentation

**Version**:
The Symfony version a page describes.
_Avoid_: Release, branch

**Indexed version**:
A version that holds chunks in the index.
_Avoid_: Available version, supported version

**Latest indexed version**:
The highest indexed version, versions being compared number by number: 8.10 is higher than 8.9.
_Avoid_: Latest version, current version, default version

**Page**:
One page of the official Symfony documentation, for a given version.
_Avoid_: Document, article, doc

**Section**:
A part of a page under one heading, with its own address.
_Avoid_: Paragraph, heading, part

**Address**:
Where a section is read on symfony.com: the address of its page, followed by the anchor of the section for every section but the first.
_Avoid_: Link, URL alone

**Anchor**:
The name symfony.com gives a section inside its page.
_Avoid_: Fragment, hash, slug

**Component**:
A part of Symfony with its own pages in the documentation, such as Messenger or the Security bundle.
_Avoid_: Package, module

**Chunk**:
The text of one section of a page, or of a part of one when the section is too long, kept in the index and found by the search.
_Avoid_: Excerpt, fragment, passage, document

**Index**:
All the chunks the search looks through, every version included.
_Avoid_: Knowledge base, vector store, corpus

**Indexing**:
Rebuilding the index of one version from its pages.
_Avoid_: Ingestion, import, sync

**Search**:
The step that picks, in the index, the chunks of one version closest to what is asked.
_Avoid_: Retrieval, lookup

**Distance**:
How far a chunk is from what is asked.
_Avoid_: Score, similarity, relevance

**Topic**:
A subject a search names without naming a component, such as validation or caching.
_Avoid_: Theme, subject

**Scope**:
How wide a search goes, stated as an intent: precise, to look up one name, option or behaviour, or broad, to survey a topic. Manuel decides how many chunks each one returns.
_Avoid_: Mode, depth, limit

**MCP client**:
An AI application outside Manuel that searches the documentation through it. Unlike the assistant, it writes no reply in a chat.
_Avoid_: Integration, external agent

**Operator**:
The person in charge of the index and of the search evaluation.
_Avoid_: Admin, maintainer

**Reference question**:
A typical question used to measure the search. It belongs to no chat.
_Avoid_: Test question, question alone

**Expected page**:
A page that answers a reference question.
_Avoid_: Target page, answer page

**Covered**:
Said of a reference question that the documentation answers.
_Avoid_: Answerable, documented

**Uncovered**:
Said of a reference question that the documentation does not answer.
_Avoid_: Unanswerable, undocumented

**Search evaluation**:
The measure of the search over every reference question: whether it finds the expected pages of the covered ones, and nothing for the others.
_Avoid_: Benchmark, score
