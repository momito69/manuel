# Tasks

## 1. Symfony 8.2.1

- [x] 1.1 Run `composer update "symfony/*" --with-all-dependencies` as `nonroot` in the php container; verify with `composer show symfony/config` that v8.2.1 or later is installed and that no package left its 8.2 constraint
- [x] 1.2 Clear the dev cache so the container dumps `config/schema.json` again; verify that `mcp.servers` accepts an object in the new schema and that `bin/console lint:yaml config/packages/mcp.yaml --parse-tags` passes
- [x] 1.3 Replace `#[Map(source: 'id.toRfc4122')]` with `#[Map(transform: 'strval')]` on the `id` of the `Chat` entity, which object-mapper v8.2.1 now also reads when mapping the domain `Chat` onto the entity; verify that the nine `DoctrineChatRepositoryTest` and seven `ChatControllerTest` tests failing after 1.1 pass

## 2. Drop the workaround

- [x] 2.1 In `.githooks/pre-commit`, replace the comment and the two `lint:yaml` runs of `config` with `run bin/console lint:yaml config --parse-tags --quiet`; verify by running the hook on a staged change
- [x] 2.2 In `.github/workflows/ci.yml`, replace the comment and the two `lint:yaml` steps of `config` with `- run: bin/console lint:yaml config --parse-tags`; verify with `bin/console lint:yaml .github/workflows`
- [x] 2.3 In `AGENTS.md`, drop the words saying `.githooks/pre-commit` checks `config/packages/mcp.yaml` for syntax only; verify by reading the paragraph
- [x] 2.4 Move `composer validate --strict`, `lint:container` and the two `lint:yaml` runs into the `lint` script of `composer.json`, have the hook and the CI job call `composer lint` alone (the CI keeps `composer audit`), and say in `AGENTS.md` what `composer lint` runs

## 3. Integration

- [x] 3.1 Run `bin/console lint:yaml config --parse-tags`, `composer lint` and the whole PHPUnit suite; all pass
- [x] 3.2 After the push, the CI job runs the single `lint:yaml config --parse-tags` step and passes

## Workflow follow-up

- Archive the change with `/openspec-archive-change` and commit it.
