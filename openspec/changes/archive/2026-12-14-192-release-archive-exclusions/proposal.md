# Proposal

## Why

The public mirror (#193, #194) publishes each release as the tree `git archive <tag>`
exports, so the article's readers can read the code of each delivered step. Today that
tree holds files that only serve the private repository, and nothing records which ones
must stay behind. Declaring them in `.gitattributes` makes that choice versioned and
reviewed, instead of a list kept in a publishing script.

## What Changes

- A `.gitattributes` marks `export-ignore` on what only serves the private workflow:
  `.github/`, `.githooks/`, `docs/agents/`, `config/secrets/`,
  `release-please-config.json`, `.release-please-manifest.json` and
  `.git-blame-ignore-revs`.
- `composer lint` no longer lints `.github/workflows/`: a new `composer lint:workflows`
  does, run by the CI and the pre-commit hook, so `composer lint` passes in the archive.
- The README asks for one's own Hugging Face key first, since the archive has no vault,
  and marks its hook and blame step for the private repository.
- The archive keeps `openspec/`, `AGENTS.md`, `CLAUDE.md` and `CHANGELOG.md`, even though
  they cite issues, pull requests and files the reader cannot open.

The automated check before each publication, and the workflow that publishes, belong to
#194.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

None: the change is tooling only, so it sets `skip_specs`.

## Impact

- New: `.gitattributes`.
- `composer.json`, `.github/workflows/ci.yml`, `.githooks/pre-commit`, `AGENTS.md` and
  `README.md`.
- `git archive` output, hence the content of every future mirror commit. A clone of this
  repository is unaffected: `export-ignore` only acts on archives.
