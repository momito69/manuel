# Proposal

## Why

`lint:yaml` checks the files of `config/packages` against the JSON schema the container
dumps to `config/schema.json`. That schema types `mcp.servers` as a list, while MCPBundle
keys its servers by name, so `config/packages/mcp.yaml` fails the check. Since the upgrade
to Symfony 8.2 (4be2aa3), the pre-commit hook and CI exclude it from the schema check and
lint it for syntax only (#156).

symfony/symfony#68876 lets the schema accept a map for a prototyped array without key
attribute. It shipped in symfony/config v8.2.1; the project still installs v8.2.0.

## What Changes

- The Symfony packages constrained to `8.2.*` are updated to their latest 8.2 patch
  release, symfony/config to v8.2.1 or later; `composer.lock` follows.
- symfony/object-mapper v8.2.1 also reads the property mappings of the `Chat` entity when
  it maps the domain `Chat` onto it, in `DoctrineChatRepository::update()`. The entity's
  `id` carried `#[Map(source: 'id.toRfc4122')]`, a path that only exists on the entity:
  read on the domain `Chat`, whose `id` is a string, it fails, so renaming, pinning and
  unpinning a chat broke. `#[Map(transform: 'strval')]` gives the same string from the
  entity's `Uuid` and leaves the domain's string as it is.
- `config/schema.json` is dumped again by the container, now typing `mcp.servers` as a
  list or a map.
- The workaround goes:
  - `.githooks/pre-commit` and `.github/workflows/ci.yml` lint all of `config` against the
    schema in one run, without `--exclude config/packages/mcp.yaml`, without the separate
    `--no-check-schema` run and without the comment explaining it.
  - `AGENTS.md` no longer says that `mcp.yaml` is checked for syntax only.
- `composer lint` runs `composer validate --strict`, `lint:container` and both
  `lint:yaml` runs before php-cs-fixer, PHPStan and Rector. The pre-commit hook and the
  CI job call it instead of listing these steps each, so they can no longer drift apart;
  the CI keeps `composer audit` on its own.

The application behaves as it did on 8.2.0.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

None: the change is tooling only, so it sets `skip_specs`.

## Impact

- `composer.lock`, `config/schema.json`, `config/reference.php`.
- `src/Chat/Infrastructure/Entity/Chat.php`.
- `composer.json`, `.githooks/pre-commit`, `.github/workflows/ci.yml`, `AGENTS.md`.
