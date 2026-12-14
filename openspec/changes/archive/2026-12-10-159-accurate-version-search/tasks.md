# Tasks

## 1. The other versions do not change a search (DOC-R3)

- [x] 1.1 Add to `PgVectorDocumentationSearcherTest` a test that indexes 40 chunks of 7.4 and 50 chunks of 8.0 closer to the question, turns `enable_sort` off, and expects the same chunks of 7.4 as before 8.0 was indexed; verify it fails with the HNSW index
- [x] 1.2 Add a migration dropping `ai_documentation_embedding_idx`, its `down()` creating it again; migrate the test database and verify the test of 1.1 and the rest of `PgVectorDocumentationSearcherTest` pass

## 2. The other pages do not change a search restricted to a component (DOC-R4)

- [x] 2.1 Add to `PgVectorDocumentationSearcherTest` a test that indexes chunks of `messenger.rst` and 50 chunks of another page closer to the question, with `enable_sort` off, and expects the chunks of `messenger.rst` in order when searching in the component "messenger"; verify it fails with the HNSW index and passes without

## 3. Integration

- [x] 3.1 Run `composer lint` and the whole PHPUnit suite; both pass
- [x] 3.2 Migrate the local database, then with 8.1 and 8.2 indexed run `app:documentation:evaluate docs/search-questions.yaml 8.1`; 22 expected pages out of 23 are in the top 5, and `controller.rst` is first for "MapRequestPayload validation failed status code 422"

## Workflow follow-up

- After the pull request is merged and deployed, run the migration in production and note the result of 3.2 on #159.
- Archive the change with `/openspec-archive-change` and commit the updated specs.
