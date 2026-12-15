# AGENTS.md

This is a Symfony project. Check `composer.json` for the exact Symfony/PHP version
in use, and read `symfony.lock` to see which recipes ran. Don't assume Doctrine,
Twig, API Platform, Messenger, or Lock are installed unless one of those says so.

## Ask before generating

If the task doesn't specify, ask rather than guess:

- Persistence: Doctrine ORM, Doctrine ODM, or none?
- Interface: server-rendered (Twig), API (Serializer, maybe API Platform), or both?
- Auth: SecurityBundle, and which authenticator?

If you can't ask (no interactive channel), state the assumption you're making and
pick the smallest option (e.g. no persistence layer) rather than scaffolding a
full stack nobody asked for.

## Adding features: Flex, not hand-wiring

Install new capabilities with `composer require <package>` (e.g. `symfony/lock`,
`symfony/messenger`, `orm-pack`) and let the Flex recipe register the bundle and
generate its config. Don't hand-edit `config/bundles.php` or hand-write a bundle's
base config; that's what the recipe is for. Don't skip a good-fit component just
because it isn't installed yet; installing it is one command.

## Conventions

Follow https://symfony.com/doc/current/best_practices.html to write idiomatic
Symfony:

- Use PHP attributes for framework metadata, and not only on controllers:
  `#[Route]`, `#[MapRequestPayload]`, `#[IsGranted]` on actions, `#[Assert\...]`
  on properties, `#[AsCommand]`, `#[AsEventListener]`, `#[AsMessageHandler]`, and
  `#[AsAlias]` / `#[AsTaggedItem]` / `#[Autoconfigure]` on services. No YAML or
  XML routing, except for the controllers of a bundle, which carry no attributes:
  their routes go in `config/routes/<bundle>.yaml`.
- Rely on autowiring and autoconfiguration. Type-hint constructor arguments and
  let the container resolve them. Where a type-hint can't express it, stay in the
  class with `#[Autowire]` (parameters, env vars, expressions) or `#[Target]` (one
  of several implementations of an interface). A YAML service definition is the
  last resort, not the first.
- Controllers extend `AbstractController`, stay thin, and delegate to services.
  What their routes share (path prefix, name prefix such as `api_chat_`,
  `format`, requirements) goes on a class-level `#[Route]`; each action keeps
  only its own suffix and methods.
- Use the framework for what it already does: Form for server-rendered forms,
  Validator for validation, Serializer for JSON, Messenger for async work,
  Security (voters, authenticators) for access control, Twig `path()`/`url()`
  instead of hardcoded URLs.
- Before hand-writing infrastructure (locks, queues, caches, HTTP clients,
  mailers, schedulers) or reaching for a third-party library, check whether a
  Symfony component covers it. It usually does.

Three specifics worth spelling out, because they are easy to get wrong:

- Bind request data with `#[MapRequestPayload]` / `#[MapQueryString]` on action
  arguments, which wires up Serializer and Validator for you, instead of calling
  `json_decode()` or `SerializerInterface` by hand. If neither package is
  installed yet, `composer require` them rather than falling back to manual
  parsing.
- Use constructor property promotion, and `readonly` classes for DTOs, value
  objects and services alike: a lazy service is a native PHP lazy object, which
  works on a `final readonly` class.
- Use `symfony/lock` (`LockFactory`) for mutual exclusion. A hand-built flag or
  lock file looks fine in review and is usually wrong under concurrency.

## Architecture

Modular monolith: one folder per business capability under `src/`, each one a
lightweight hexagon. Removing a feature means deleting its folder in `src/` and
its mirror in `tests/`.

```
src/
  Kernel.php
  Shared/            # only what two modules actually share; Application/Port/ holds the buses
  Chat/              # one module = one business capability, namespace App\Chat
    Domain/          # zero Symfony
      Model/         #   entities, value objects, read models
      Enum/          #   enumerations
      Port/          #   business ports: repositories, external services seen by the business
      Exception/
    Application/     # Command/, Query/ and Event/: one message + its handler; depends on Domain
                     # (Symfony wiring attributes and validation constraints are tolerated here, nothing else)
    Infrastructure/  # port adapters, one folder per kind (Repository/, Entity/, Mapper/...);
                     # external dependencies live here
    Presentation/    # entry points, one folder per channel; depends on ports
      Http/          #   Controller/, Input/ (request payloads), Output/ (response bodies)
      Console/       #   Command/ (console commands), Input/ (arguments and options)
tests/
  Chat/              # same layout as the module, plus Fake/ for test doubles
```

Rules:

- A module imports from another module only through its `Domain` and the events
  of its `Application/Event/`, never its `Infrastructure` or `Presentation`.
- `Presentation` and `Application` receive a port by injection; autowiring
  resolves the adapter. A test replaces the adapter with a fake that implements
  the port, without knowing the underlying library.
- Two kinds of ports: the business ports in `Domain/Port/`, and the ports the use
  cases need to run, the buses, in `Shared/Application/Port/` (their signatures
  carry the `CommandInterface`, `QueryInterface` and `EventInterface` markers).
- Validation happens at the entry point: `#[Assert\...]` constraints go on the
  `Input/` class of each channel, bound by `#[MapRequestPayload]` over HTTP and
  `#[MapInput]` on the console, which turns a violation into the channel's own
  error. A command also carries the constraints that must hold whoever sends it,
  checked by the `validation` middleware of its bus. Each keeps its own limits:
  a channel may accept less than the command.
- Nothing enters `Shared/` until two modules need it.
- Empty subfolders are not created ahead of time (`Application/`, `Shared/`...).
- A module is named after a business capability (`Identification`, `Catalog`),
  not a technology nor an entity.
- Lightweight CQRS via Messenger, three buses: `command.bus` (writes, default
  bus), `query.bus` (reads) and `event.bus` (notifies). One use case = one
  `readonly` message in `Application/Command/` or `Application/Query/` with its
  handler next to it. The message implements the `CommandInterface` or
  `QueryInterface` marker (`Shared/Application/Command/`, `Shared/Application/Query/`),
  the handler implements `CommandHandlerInterface` or `QueryHandlerInterface`:
  the interface is what registers it on the right bus, no `#[AsMessageHandler]`
  attribute. The method stays `__invoke(<Message> $m)`, that is what Messenger
  reads to bind message and handler. Never dispatch on `MessageBusInterface` directly: go
  through the ports of `Shared/Application/Port/` — `CommandBusInterface::command()`,
  `QueryBusInterface::query()` (returns the handler result) and
  `EventBusInterface::publish()`, implemented with Messenger in `Shared/Infrastructure/Bus/`.
  The controller builds the message and dispatches it; it holds no logic.
- An event is a past fact, named in the past tense (`SongIdentified`),
  `readonly`, implements `EventInterface` (`Shared/Application/Event/`),
  and lives in `Application/Event/` of the module that emits it: it ends a use
  case, like `ChatCreated` at the end of `CreateChatCommand`.
  A command handler publishes it through `EventBusInterface::publish()`, whose adapter
  adds the `DispatchAfterCurrentBusStamp`: the event goes out after the current command,
  never during it. It may have no handler at all (`allow_no_handlers`). Another
  module reacts to it with a handler in its `Application/EventHandler/` that
  implements `EventHandlerInterface`: this is the only way for a module to react
  to another without knowing it.
- No projections nor event sourcing until a concrete need calls for them.
- `command.bus` carries, in this order, `validation`, `doctrine_ping_connection`
  and `doctrine_transaction`: a command handler runs inside a transaction, and
  deferred events (`dispatch_after_current_bus`, present by default before these
  middlewares) go out after the commit, never before.
- Doctrine entities live in `<Module>/Infrastructure/Entity/`; the attribute
  mapping scans all of `src/`. No `src/Entity` nor `src/Repository` folder.
- Tests: handlers, domain and adapters are unit-tested with fakes of the ports.
  Each controller keeps a short `WebTestCase` (happy path + validation errors)
  that checks the wiring. Test doubles are hand-written in `tests/<Module>/Fake/`
  and typed on the ports; no `createMock()`.
- These rules are checked by PHPat inside `composer lint`: one class per concern
  in `tests/Architecture/`, registered in `phpstan.dist.neon`. A new rule goes
  there, and is proven once by breaking it on purpose.

## Hosting

Where each part of Manuel runs (API on an OVH VPS, Flutter client on Cloudflare
Pages and the stores, `momito.app` domain) and how it is deployed is written in
`docs/deployment.md`. Update that file when a hosting decision changes.

## Everyday workflow

- Run the app with `symfony serve -d`, and commands with `symfony console ...`
  (or `bin/console` when the Symfony CLI isn't available).
- Inside the Docker dev container, run Composer as `nonroot`:
  `docker compose exec -u nonroot php composer require ...`. The default user is
  root, so files written by a Flex recipe would land as `root:root` on the host
  bind mount and be read-only in the IDE. Fix a slip with
  `docker compose exec php chown 1000:1000 <files>`.
- When something fails, read `var/log/dev.log` and the web profiler
  (`/_profiler`) before changing code.
- If `maker-bundle` is installed, prefer `bin/console make:*` with every argument
  passed up front and `--no-interaction` where supported: makers prompt on a
  terminal by default, which hangs a non-interactive shell. If a maker still
  needs interactive input, hand-write the code instead.
- If Doctrine ORM is installed, schema changes go through migrations
  (`bin/console make:migration`, then `doctrine:migrations:migrate`), never
  `doctrine:schema:update` or hand-written SQL.
- `.env` is committed and holds defaults only. Real secrets belong in `.env.local`
  (git-ignored) or the secrets vault (`bin/console secrets:set`), read via
  `%env(...)%`.

## Testing

Install `symfony/test-pack` if it isn't already. Functional/HTTP tests extend
`WebTestCase`; service-level tests extend `KernelTestCase`. Run
`php bin/phpunit` (falls back to `vendor/bin/phpunit`). A feature isn't done
until it has a test that exercises it the way a caller would, an HTTP request for
a controller or a service call for a service, not just "it didn't throw."

Call every assertion on `$this`, `$this->assertSame()` as well as Symfony's
`$this->assertResponseIsSuccessful()`; `self::` only where there is no `$this`,
in a static closure or a static helper. Rector enforces it for PHPUnit's own
assertions, not for Symfony's.

`composer infection` runs Infection, mutation testing on all of `src/`: a mutant
that survives is a line the tests run without checking it. The CI runs it on the
lines a branch adds or modifies against `main`, and fails as soon as one mutant
survives or runs uncovered (`minMsi: 100` in `infection.json5`). The local report is
in `var/infection/`; in CI, the escaped mutants are in the job log and annotated on
the pull request.
A kernel test reads validation constraints and the MCP tool schema from
`var/cache`, which a mutant of an attribute never reaches: test them on metadata
read at runtime, with `tests/Documentation/AttributeValidator.php` or the MCP
SDK's `SchemaGenerator`. A mutant that cannot change any behaviour is ignored in
`infection.json5`, with a comment saying why.

Every route under `/api` requires a signed-in user. Functional tests send a
token signed with the test keyset of `.env.test`, built by
`tests/Chat/Presentation/Http/OidcToken.php`; no test calls Google.

The suite needs the test database migrated: run
`bin/console --env=test doctrine:database:create --if-not-exists` then
`bin/console --env=test doctrine:migrations:migrate --no-interaction` once per
clone and after each new migration (inside the php container when using Docker).

## Code style

Symfony's coding standard, the `@Symfony` php-cs-fixer ruleset (a PSR-12-derived
superset). Its naming rules apply too: suffix `Interface`, `Trait`, `Exception`,
prefix `Abstract`, including on hexagonal ports (`AssistantInterface`, not
`Assistant`). An adapter is named after the technology it wraps, then its port
without `Interface`: `DoctrineChatRepository` implements
`ChatRepositoryInterface`. A service is named after what it does, an agent noun whose method
is the matching verb: `DocumentationChunkerInterface::chunk()`,
`DocumentationIndexerInterface::index()`. php-cs-fixer (`@Symfony`,
`@Symfony:risky`, `declare_strict_types`), PHPStan (level max,
Symfony/Doctrine/PHPUnit extensions) and Rector (the PHP, Symfony, Doctrine and
PHPUnit upgrade sets of the installed versions, in `rector.php`) are dev
dependencies. `composer lint` validates `composer.json`, lints the container and
the YAML of `config/`, then runs all three in check mode; `composer cs:fix`
applies the style fixes and `composer rector` the upgrades.
`composer lint:workflows` lints the YAML of `.github/workflows/`, kept apart
because the public mirror ships no `.github/`. Both run in CI and in the
versioned pre-commit hook; enable the hook once per clone with
`git config core.hooksPath .githooks`.

Everything committed to the repository is written in English: code, comments,
docblocks, config, commit messages, composer metadata, and the assistant's
system prompt in `config/packages/ai.yaml` (the assistant still answers in the
language of the user).

No useless comments: don't comment what the code already says, and don't
restate obvious config (variable name, value...) in a comment. A comment is
only justified for a non-obvious intent or pitfall.

## Discover, don't guess

Framework APIs change between versions and your training data may be stale. Look
things up in the project instead of relying on memory:

- `bin/console about`: versions, environment, paths.
- `bin/console debug:router`, `debug:container`, `debug:autowiring <name>`,
  `debug:config <bundle>`, `config:dump-reference <bundle>`: what exists and how
  it is configured.
- `bin/console lint:container`, plus `lint:twig templates/` where Twig is installed,
  and `lint:yaml` as `composer lint` runs it: validate before running.
- Read the installed source and docblocks under `vendor/`.
- Docs: https://symfony.com/doc/current/ (switch to the version matching
  `composer.json` if it differs).

## Agent skills

### Issue tracker

Issues live in the repository's GitHub Issues, handled with `gh`. See `docs/agents/issue-tracker.md`.

### Triage labels

The five default triage roles, each label named after its role. See `docs/agents/triage-labels.md`.

### Domain docs

Single-context: one `GLOSSARY.md` and `docs/adr/` at the repository root. See `docs/agents/domain.md`.
