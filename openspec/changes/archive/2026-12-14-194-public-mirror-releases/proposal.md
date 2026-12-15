# Proposal

## Why

The article's readers should be able to check out the code of each delivered step. The
public mirror `momito69/manuel` (#193) is ready, and `.gitattributes` (#192) says what
stays behind, but nothing publishes a release there yet.

## What Changes

- A reusable workflow publishes one tag to the mirror. It checks the archive first, then
  commits the tree as `Release <tag>` on top of the previous release, as the noreply
  identity, and pushes the commit with a tag of the same name.
- `release.yml` calls it from a new job when release-please has just cut a release. The
  tag release-please creates with `GITHUB_TOKEN` starts no workflow, so a workflow
  listening for `v*` tags would never run.
- The same workflow can be started by hand with a tag, to replay a publication or to
  publish `v0.1.0`, which predates `.gitattributes`. Every archive applies the exclusions
  of the default branch, so an old tag leaves out what the current rules leave out.
- Publishing a tag the mirror already has pushes nothing.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

None: the change is tooling only, so it sets `skip_specs`.

## Impact

- New: the publishing workflow and its script, under `.github/`, which the archive
  leaves out.
- `.github/workflows/release.yml`: the release-please step exposes its outputs, and a
  publishing job follows it.
- The mirror's `main` branch and tags. Its branch protection forbids force pushes, so
  publishing only ever adds a commit.
- `docs/deployment.md` names the mirror and its deploy key.
