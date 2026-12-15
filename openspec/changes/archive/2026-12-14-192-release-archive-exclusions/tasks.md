# Tasks

## 1. Archive exclusions

- [x] 1.1 Write `.gitattributes` with `export-ignore` on `/.github`, `/.githooks`, `/docs/agents`, `/config/secrets`, `/release-please-config.json` and `/.release-please-manifest.json`; verify that the archive of the staged tree (`git archive $(git write-tree) | tar -t`, since `HEAD` holds no `.gitattributes` until the commit) lists none of them and still lists `openspec/`, `AGENTS.md`, `CLAUDE.md`, `CHANGELOG.md` and `.gitattributes`
- [x] 1.2 Verify that the leak search of #192's acceptance criteria, extended to the owner's local login, finds nothing in the archive of the staged tree; this change does not write the searched words, or the archive would match itself

## 2. What follows the excluded paths

- [x] 2.1 Exclude `/.git-blame-ignore-revs`; verify it is absent from the archive of the staged tree
- [x] 2.2 Move `lint:yaml .github/workflows` from `composer lint` to a `composer lint:workflows` script, run by the CI lint job and the pre-commit hook, and update `AGENTS.md`; verify that `composer lint` passes in the extracted archive and `composer lint:workflows` passes in the repository
- [x] 2.3 Make the README ask for one's own Hugging Face key in `.env.local` first, and mark its hook and blame step for the private repository; verify the README names no file the archive leaves out except as the private repository's alternative

## 3. Integration

- [x] 3.1 Extract the archive of the staged tree into a temporary directory, run `composer install` then the whole suite there inside the php container, against the migrated test database; both pass
- [x] 3.2 Run `composer lint` and `composer lint:workflows` in the repository; both pass

## Workflow follow-up

- #194 runs the checks of 1.1 and 1.2 before each publication, and publishes from a job of `release.yml` (the tag created with `GITHUB_TOKEN` starts no workflow).
- Archive the change once the pull request is merged.
