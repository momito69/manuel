# Tasks

## 1. release-please

- [x] 1.1 Write `release-please-config.json` (package `.`, `release-type: simple`, `initial-version: 0.1.0`, `bump-minor-pre-major: true`) and `.release-please-manifest.json` (`".": "0.0.0"`); verify both parse with `jq`
- [x] 1.2 Write `.github/workflows/release.yml`: on push to `main`, job permissions `contents: write`, `issues: write` (release-please labels its pull requests through the issues API) and `pull-requests: write`, `googleapis/release-please-action` pinned to `668c1de704f17c706ec89857d41bc761a4835d9a # v5.0.2`; verify with `composer lint` (`lint:yaml .github/workflows`)
- [x] 1.3 Add a "Releases" section to `docs/deployment.md`: release-please opens the release pull request on each push to `main`, merging it tags `v*` and publishes the GitHub release; verify every fact against the workflow and config

## 2. Integration

- [x] 2.1 Run `composer lint` and the whole suite; both pass

## Workflow follow-up

- Before merging, the owner turns on "Allow GitHub Actions to create and approve pull requests" in Settings > Actions > General.
- After merging, the push to `main` opens the release pull request; merging it creates `v0.1.0` and the GitHub release.
- Archive the change once the pull request is merged.
