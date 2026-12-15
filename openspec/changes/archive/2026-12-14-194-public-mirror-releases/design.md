# Design

## Context

release-please runs on every push to `main` and, when its release pull request is merged,
tags the commit `v<version>` with `GITHUB_TOKEN`. Its step has no `id`, so its outputs
(`release_created`, `tag_name`) are not read yet. The only tag so far is `v0.1.0`, cut
before `.gitattributes` existed: its own archive holds 22 private-only paths, and none of
the leak search of #192.

The mirror `momito69/manuel` has a `main` branch holding one commit with a README, no
tag, and Actions disabled. Its deploy key has write access; the private half is the
secret `PUBLIC_MIRROR_DEPLOY_KEY` of this repository. Its `main` refuses force pushes.

## Goals / Non-Goals

**Goals:** one commit and one tag in the mirror per release, nothing of the private
history, a publication that can be replayed safely.

**Non-Goals:** deploying the API, which keeps its own flow in `docs/deployment.md`;
editing the archived documentation (`AGENTS.md`, `openspec/`) for the mirror, which #192
already settled.

## Decisions

### A job of `release.yml`, calling a reusable workflow

The release-please step gets an `id`, and a `public-mirror` job follows it with
`needs: release-please` and
`if: needs.release-please.outputs.release_created == 'true'`. It calls
`.github/workflows/public-mirror.yml` with `tag: ${{ needs.release-please.outputs.tag_name }}`
and passes `PUBLIC_MIRROR_DEPLOY_KEY` by name, not `secrets: inherit`.

`public-mirror.yml` accepts both `workflow_call` and `workflow_dispatch`, with the same
required `tag` input, so a replay runs exactly what a release runs.

Alternative considered: a PAT or GitHub App token for release-please, so that its tag
starts a `push: tags: v*` workflow. It needs a secret with write access to this
repository for a gain the job already gives. The deploy flow can follow the same
pattern later.

### Exclusions from the default branch

The job checks out the default branch with its full history and tags, and builds the
tree with `git archive --worktree-attributes <tag>`. The `.gitattributes` of the
checkout then applies on top of the tag's own, so `v0.1.0`, or any tag cut before a rule
was added, leaves out what the current rules leave out. On a release run `main` may have
moved past the tag by the time the job starts; only `.gitattributes` and the script come
from the checkout, so that changes nothing unless one of them changed in between.

Alternative considered: honour only the tag's own `.gitattributes`. `v0.1.0` would then
never be publishable, and the mirror would start at the next release.

### Checks before anything is pushed

`git archive` already applies `.gitattributes`, so checking the archive against it would
prove nothing. The script checks it against a fixed list instead, a safety net in case a
rule is dropped from `.gitattributes`: `.github`, `.githooks`, `docs/agents` and
`config/secrets`, the paths of #192's acceptance criteria. It then runs the leak search
of #192 on the extracted files, binary ones included, extended to the owner's local
login, and prints only the names of the matching files. The patterns live in the script,
which the archive leaves out with `.github/`, so they never reach the mirror. Either
check stops the script before it clones the mirror, and fails the job.

### One script, run locally against a bare repository

The publication is one shell script, `.github/scripts/publish-public-mirror.sh <tag>
<mirror-url>`, so it can be tested on a machine against a local bare repository instead
of the real mirror. The workflow only loads the key and calls it.
`.github/scripts/test-publish-public-mirror.sh` builds a source repository and a bare
mirror in a temporary directory and runs it against them; the CI lint job runs it.

It first refuses anything but an existing tag of the form `v<major>.<minor>.<patch>`,
which `workflow_dispatch` would otherwise accept as a branch, a SHA or an option. A
failure of `tar` or of `grep` itself fails the checks instead of passing them as clean.
Then, in a temporary directory, it:

1. Clones the mirror's `main`.
2. Stops with success, pushing nothing, when the mirror already has the tag.
3. Stops with failure when the mirror's newest tag (by version order) is newer than the
   tag: a release only goes on top of older ones, so the mirror's history follows the
   version order.
4. Empties the working tree (`git rm -rq .`), extracts the archive, `git add -A -f`: the
   archive's own `.gitignore` must not drop a file the tag tracks.
5. Commits with `Release <tag>` as `momito69 <95021548+momito69@users.noreply.github.com>`,
   set as both author and committer through `GIT_AUTHOR_*` and `GIT_COMMITTER_*`, with
   `--allow-empty` so a release that changes no exported file still gets its commit.
6. Tags the commit with an annotated tag of the same name, then pushes `main` and the tag
   with one `git push --atomic`, never `--force`.

The diff between two consecutive mirror commits is then the diff between the two
archives.

### The key

The workflow feeds the secret to `ssh-agent` through `ssh-add -` on standard input; it
is never written to a file, echoed or passed on a command line. GitHub masks it in the
log anyway. `known_hosts` holds GitHub's published `ed25519` host key, written in the
workflow, rather than `ssh-keyscan`, so a spoofed host is refused. `concurrency:
public-mirror`, on the job, keeps two publications from racing on `main`.

## Risks / Trade-offs

- [A tag published once is wrong] → the mirror forbids force pushes and the script never
  rewrites; a fix ships as the next release.
- [The first publication cannot run before the merge] → `workflow_dispatch` only exists
  once the workflow is on `main`; the script is tested locally first, and `v0.1.0` is
  published by hand right after the merge.
- [GitHub keeps one pending run per concurrency group: a third publication queued
  behind a running and a pending one cancels the pending one] → replay the cancelled tag
  by hand; two releases in a row are already rare.
- [GitHub rotates its host key] → the job fails on the SSH step without pushing; the
  pinned key is updated from GitHub's documentation.

## Migration Plan

Merge, then start `public-mirror.yml` by hand with `v0.1.0`. Every later release
publishes itself.
