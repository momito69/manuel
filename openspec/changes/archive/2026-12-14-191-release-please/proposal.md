# Proposal

## Why

The repository has no tag and no release. The public mirror (#192 to #194) publishes one
commit per release, so releases must exist first (#191). Commits already follow
Conventional Commits, which release-please reads.

## What Changes

- A `Release` workflow runs release-please on every push to `main`. It opens or updates a
  release pull request that maintains `CHANGELOG.md` and the version; merging it creates
  the `v*` tag and the GitHub release.
- The first release is `v0.1.0`, even though the history holds breaking commits
  (`refactor(chat)!`, `feat(chat)!`); after it, a breaking change bumps the minor version
  until 1.0.0.
- `docs/deployment.md` says how a release is cut.

Pushing the image to GHCR on a `v*` tag stays out of scope.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

None: the change is tooling only, so it sets `skip_specs`.

## Impact

- New: `.github/workflows/release.yml`, `release-please-config.json`,
  `.release-please-manifest.json`; release-please later adds `CHANGELOG.md` and
  `version.txt` through its release pull request.
- `docs/deployment.md`.
- Repository setting: "Allow GitHub Actions to create and approve pull requests" must be
  on, which the owner switches in Settings > Actions > General.
