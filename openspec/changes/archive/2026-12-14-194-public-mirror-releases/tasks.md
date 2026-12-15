# Tasks

## 1. Publishing script

- [x] 1.1 Write `.github/scripts/publish-public-mirror.sh <tag> <mirror-url>`: clone, empty the tree, extract `git archive --worktree-attributes <tag>`, commit `Release <tag>` as the noreply identity, annotated tag, `git push --atomic` of `main` and the tag; verify against a local bare repository seeded with a README commit that publishing `v0.1.0` adds one commit and its tag, that `git log --format='%ae %ce'` of the bare repository shows only the noreply e-mail on the new commit, and that the commit's tree equals the extracted archive
- [x] 1.2 Make the script stop with success and push nothing when the mirror already has the tag; verify that a second run on `v0.1.0` leaves the bare repository's refs unchanged (`git for-each-ref` before and after)
- [x] 1.3 Make the script stop with failure when the mirror's newest tag is newer than the given tag; verify with a newer tag created in the bare repository
- [x] 1.4 Make the script stop with failure before cloning when the archive lists a path of `.github`, `.githooks`, `docs/agents` or `config/secrets`, or matches the leak search of #192 extended to the owner's local login; verify each check fails on a throwaway tag that breaks it, and that the archive of `v0.1.0` passes both
- [x] 1.5 Refuse anything but an existing `v<major>.<minor>.<patch>` tag, add the archive with `git add -A -f`, and fail the checks when `tar` or `grep` itself fails; verify that `main`, a SHA, an option, `v0.1` and a missing tag are refused with that reason, that a tracked file matching `.gitignore` reaches the mirror, and that two releases in a row leave the mirror with the diff of their archives

## 2. Workflows

- [x] 2.1 Write `.github/workflows/public-mirror.yml` with `workflow_call` and `workflow_dispatch` taking a required `tag`, `permissions: contents: read`, `concurrency: public-mirror`, a checkout of the default branch with all history (tags included), GitHub's pinned `ed25519` host key, and the key loaded through `ssh-add -`; verify with `composer lint:workflows`
- [x] 2.2 Give the release-please step of `release.yml` an `id` and add the `public-mirror` job gated on `release_created`, calling `public-mirror.yml` with `tag_name` and `PUBLIC_MIRROR_DEPLOY_KEY`; verify with `composer lint:workflows`, and that `release_created` and `tag_name` are the output names of the pinned release-please-action version

## 3. Documentation

- [x] 3.1 Add a public mirror section to `docs/deployment.md`: the mirror, what each release adds there, the deploy key secret, the replay by hand, and that the exclusions of the default branch apply to every tag; verify it names only files that exist

## Workflow follow-up

- After the merge, start `public-mirror.yml` by hand with `v0.1.0`, then check the acceptance criteria of #194 on the mirror: one commit and the tag, only the noreply e-mail, a rerun pushes nothing, no key in the log.
- Update #194's text: the workflow is started by `release.yml` and by hand, not by the `v*` tag.
- Archive the change once the pull request is merged.
