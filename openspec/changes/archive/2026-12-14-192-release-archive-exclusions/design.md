# Design

## Context

`git archive` leaves out every path whose `export-ignore` attribute is set, read from the
`.gitattributes` of the archived tree. `.claude/`, `.audit/`, `.env.local` and the secrets
vault's decrypt keys are untracked, so no archive ever sees them. Today the archive of
`HEAD` matches none of the leak patterns of #192.

## Decisions

### What leaves, and why

| Path | Reason |
|---|---|
| `.github/` | CI, Claude review, Dependabot and release-please need secrets and settings of the private repository; the mirror runs no Actions. |
| `.githooks/` | Only enabled in a clone of the private repository, for its pre-commit lint. |
| `docs/agents/` | Drives the agent skills against the private tracker and project board. |
| `config/secrets/` | Holds the Hugging Face key, encrypted. It cannot be decrypted without the untracked private keys, but leaving it out shows that no secret leaves, even encrypted. `.env` keeps `HUGGINGFACE_API_KEY=` empty, so the app and its tests run without the vault. |
| `release-please-config.json`, `.release-please-manifest.json` | Only read by the release workflow, which stays behind with `.github/`. |
| `.git-blame-ignore-revs` | Lists commits of the private history, which the mirror does not have. |

### What follows the excluded paths

`composer lint` linted `.github/workflows/`, so it would fail in the archive. That step
moves to its own script, `composer lint:workflows`, which the CI lint job and the
pre-commit hook run after `composer lint`: both stay behind with the paths they lint.

The README sent a new developer to the dev vault first. It now asks for one's own key in
`.env.local`, and keeps the vault for the private repository. Its step enabling the
pre-commit hook and `.git-blame-ignore-revs` is marked for the private repository too:
in the archive, `blame.ignoreRevsFile` would point to a missing file and make
`git blame` fail.

`docs/deployment.md` stays: it names the host, the domains and the names of the deploy
secrets, none of which is a secret. `.env` keeps the Google OAuth client id, which is
public.

### What stays, with its dead links

`openspec/` (specs and archived changes), `AGENTS.md` and `CLAUDE.md` describe the rules
and conventions the article shows; `CHANGELOG.md` summarises each release. They cite
issues and pull requests of the private repository, and `AGENTS.md` points to
`docs/agents/`: the reader follows the text, not those links. Editing them for the
mirror would fork the documentation.

`.gitattributes` itself stays: it only names paths.

### Anchored patterns

Each path is written anchored to the root, without a trailing slash:
`/.github export-ignore`. `git archive` skips a directory whose attribute is set, with
everything under it, and an anchored pattern never matches a deeper path of the same
name.

## Risks / Trade-offs

- [A new private-only path is added later and forgotten] → #194 checks the archive
  before each publication; `.gitattributes` is the one place to extend.
- [An excluded file turns out to be needed to install or test] → the extracted archive
  must pass `composer install` and the whole suite before this change is merged.
