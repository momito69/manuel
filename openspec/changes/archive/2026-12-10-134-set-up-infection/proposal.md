# Proposal

## Why

The suite says which lines of `src/` run, not which ones a test checks: a test can execute
a line and assert nothing about it. Infection mutates `src/` (a condition flipped, a return
value changed, a call removed) and runs the tests against each mutant; a mutant that
survives points to a test that does not check what it covers (#134).

## What Changes

- `infection/infection` becomes a dev dependency, configured in `infection.json5` on `src/`,
  with a minimum MSI of 100%, which both the local run and the CI enforce: no mutant may
  survive.
- `composer infection` runs it locally on all of `src/`, with the Xdebug of the dev image in
  coverage mode.
- The CI "Tests" job collects coverage with PCOV while PHPUnit runs, then runs Infection on
  the lines a branch adds or modifies against `main`, reusing that coverage. It does not run
  on `main` itself.
- The first full run on `main` scores 92.9%: 41 of its 578 mutants survive. Tests kill
  them, at the bounds of the validation constraints, in the evaluation of the search, the
  RST chunker, the evaluation command and the schema of the MCP tool. Two mutants that
  cannot change any behaviour are ignored in `infection.json5`, each with its reason.
- `AGENTS.md` and `README.md` say what `composer infection` does and when the CI runs it.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

None: the change is tooling only, so it sets `skip_specs`.

## Impact

- `composer.json`, `composer.lock`, `infection.json5`.
- Tests and fixtures of the Documentation module; `EvaluateDocumentationSearchQuery` loses
  the default of its limit, which only a test used.
- `.github/workflows/ci.yml`.
- `AGENTS.md`, `README.md`.
