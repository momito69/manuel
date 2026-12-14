# Design

## Context

`.github/workflows/` holds `ci.yml` (on every push), `docker.yml` and `claude-review.yml`;
Dependabot updates their actions weekly with a `ci` prefix. The repository's default
workflow token is read-only, and Actions may not create pull requests. `composer.json` has
no `version` field: the Git tag is the version.

## Decisions

### Release type `simple`, driven by a manifest

`release-please-config.json` declares one package, `.`, with `release-type: simple`, and
`.release-please-manifest.json` starts it at `0.0.0`. The `simple` type writes the version
to `version.txt` and the notes to `CHANGELOG.md`; the `php` type would maintain a
`version` field in `composer.json`, which the project keeps out.

With no tag and a manifest at `0.0.0`, release-please finds no previous release and does
not bump: it takes `initial-version`, `0.1.0`, instead of its `1.0.0` default.
`bump-minor-pre-major: true` then makes a breaking commit bump the minor version while
the major is 0, for the releases after it.

No `bootstrap-sha`: the first changelog lists the releasable commits of the whole history.

### The workflow

`.github/workflows/release.yml` runs on `push` to `main`, with `contents: write`,
`issues: write` (release-please labels its pull requests `autorelease: pending` then
`autorelease: tagged` through the issues API) and `pull-requests: write` for its job only, and calls
`googleapis/release-please-action@668c1de704f17c706ec89857d41bc761a4835d9a # v5.0.2`
with the default `GITHUB_TOKEN`. The action is pinned to a commit SHA because it holds
write permissions; Dependabot keeps the SHA and its comment up to date. A `concurrency`
group without `cancel-in-progress` queues two close pushes instead of letting both runs
update the release pull request at once.

## Risks / Trade-offs

- [A push made with `GITHUB_TOKEN` triggers no workflow] → CI does not run on the release
  pull request. It only changes `CHANGELOG.md`, `version.txt` and the manifest, and the
  merge commit on `main` runs CI as usual.
- [The `v*` tag and the GitHub release are created with `GITHUB_TOKEN` too] → they start
  no workflow, so the future deploy cannot listen for the tag: it will run as a job of
  `release.yml` once the action reports `release_created`, or the action will get a PAT
  or GitHub App token.
- [Rebase merge of the release pull request] → release-please finds the merged release
  pull request through its `autorelease: pending` label, whatever the merge method; the
  pull request holds a single commit, so a rebase lands it as is.

## Migration Plan

1. The owner turns on "Allow GitHub Actions to create and approve pull requests".
2. Merging this change runs the workflow, which opens the `v0.1.0` release pull request.
3. Merging that pull request creates the `v0.1.0` tag and the GitHub release.
