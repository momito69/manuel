# Design

## Context

- PHPUnit 13.4 runs the suite; `phpunit.dist.xml` already declares `src/` as the source.
  Many tests need the test database (Doctrine repositories, pgvector searches, controllers),
  rolled back after each test by the DAMA bundle.
- The dev image (`frankenphp_dev`) ships Xdebug, in `develop` mode by default
  (`XDEBUG_MODE` in `compose.override.yaml`). The CI installs PHP with `setup-php` and
  `coverage: none`.
- The CI runs on `push` only. Its "Tests" job starts a pgvector service, migrates the test
  database and runs `bin/phpunit`.
- Infection 0.35 supports Symfony 8 and PHPUnit 13.

## Goals / Non-Goals

**Goals:**
- One minimum MSI, read by the local run and the CI from the same file.
- The CI cost stays close to today's: one PHPUnit run, then mutants of the changed files only.
- No surviving mutant: `minMsi` is 100.

**Non-Goals:**
- Mutating `tests/`, `migrations/` or `config/`.

## Decisions

- **`infection.json5` holds the source, the logs and `minMsi: 100`.** The text log and the
  HTML report go to `var/infection/`, which git already ignores, and so do the temporary
  files (`tmpDir`). A mutant that cannot change any behaviour is ignored there by mutator,
  on its method or on its line of source, with a comment saying why. A run whose files
  yield no mutant passes (`ignoreMsiWithNoMutations`): a branch that only touches
  configuration has nothing to score.
- **Attribute mutants are tested on metadata read at runtime.** A kernel test reads the
  validation constraints from `var/cache/test/validation.php` and the MCP tool schema from
  the compiled container, so a mutant that changes an attribute never reaches it. The
  bounds of the constraints are tested with a validator built from the attributes
  (`Validation::createValidatorBuilder()->enableAttributeMapping()`), and the tool schema
  with the MCP SDK's `SchemaGenerator`; the `tools/list` test checks that the server
  serves that generated schema.
- **Locally, Xdebug in coverage mode.** `composer infection` passes
  `--initial-tests-php-options="-d xdebug.mode=coverage"`, so it works whatever
  `XDEBUG_MODE` the container started with, and uses `--threads=max`.
- **In CI, inside the "Tests" job, with PCOV.** The job switches to `coverage: pcov`, makes
  PHPUnit write `--coverage-xml` and `--log-junit` into `var/infection/coverage`, then runs
  `infection --threads=max --coverage=var/infection/coverage --skip-initial-tests` with
  `--git-diff-lines --git-diff-base=origin/main`: only the lines a branch adds or modifies
  are mutated, so a branch answers for its own lines, not for the mutants already in the
  files it touches. The mutants reuse the database the job
  already migrated, and the suite runs once. On GitHub Actions, Infection reports each
  escaped mutant in the job log and as an annotation on the pull request; the HTML report
  stays on the runner. The checkout fetches the whole history so that
  `origin/main` exists, and the Infection step is skipped on `main`, where the diff is empty.

## Risks / Trade-offs

- PCOV slows the PHPUnit run of the "Tests" job a little on every push.
- Mutants run in parallel against one test database. The DAMA rollback isolates their
  writes, but two processes inserting the same fixed identifier wait for each other's
  rollback; with `--threads=max`, that can make a mutant time out instead of failing.
- `minMsi` counts an uncovered mutant as escaped, so a branch that touches a line no test
  runs fails, even when its tests pass.
- A mutant already in a file a branch touches, on a line it leaves alone, is not checked
  in CI; only the full local run catches it.
