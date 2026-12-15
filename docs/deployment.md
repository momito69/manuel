# Hosting and deployment

Decisions taken on 2026-09-27 (client stack revised on 2026-09-29). This file is the reference for where each part
of Manuel runs and how it gets there. Update it when a decision changes.

## Overview

| Component | Address | Hosted on | Deployed by |
|---|---|---|---|
| Portfolio (landing page for all apps, deferred) | `momito.app` | Cloudflare Pages | to decide with the portfolio |
| Manuel client, web build (Expo, `momito69/manuel-app`) | `manuel.momito.app` | Cloudflare Pages | GitHub Actions → Cloudflare Pages |
| Manuel client, Android and iOS (same Expo code) | — | Google Play, App Store | EAS Build |
| Manuel API (this repository) | `api.manuel.momito.app` | OVH VPS | GitHub Actions → GHCR → SSH |

## Domain and DNS

- `momito.app` is the umbrella domain for every app. One subdomain per app,
  `api.<app>.momito.app` for its API. Registered at OVH.
- DNS is delegated to Cloudflare (free plan). The front records are created by
  Cloudflare Pages; the API record is an `A` record to the VPS IP, **DNS only**
  (grey cloud) so that Caddy can obtain its Let's Encrypt certificate itself.
- `.app` is HSTS-preloaded: browsers refuse plain HTTP on it. Every endpoint is
  HTTPS anyway (Caddy on the VPS, Cloudflare for the front).

## API on the VPS

- Server: OVH VPS-1 (2 vCore, 4 GB RAM, 40 GB NVMe, Ubuntu 26.04, Strasbourg),
  automated snapshot backup enabled. Docker installed from the official apt
  repository, `ufw` allowing 22, 80 and 443 only.
- The VPS never holds the source code. It holds one directory (for example
  `/srv/manuel`) with `compose.yaml`, `compose.prod.yaml` and an untracked
  `.env` carrying the infrastructure values: `SERVER_NAME=api.manuel.momito.app`,
  `DEFAULT_URI=https://api.manuel.momito.app`, `POSTGRES_PASSWORD`,
  `CADDY_MERCURE_JWT_SECRET`, `SYMFONY_DECRYPTION_SECRET` (see
  [Application secrets](#application-secrets)),
  `CORS_ALLOW_ORIGIN=^https://manuel\.momito\.app$`, `HUGGINGFACE_BILL_TO` and
  `OIDC_AUDIENCE`.
- The `php` service image in `compose.prod.yaml` must point to
  `ghcr.io/momito69/manuel-api` (to be done with the first release).
- Postgres runs as the `database` service on the same VPS with a named volume.
  The OVH snapshot is not a consistent database backup: a scheduled `pg_dump`
  copied off the machine is still required.
- The vector index of the Symfony documentation lives in the same Postgres
  (pgvector extension, same named volume). It can be rebuilt at any time from
  GitHub, so it needs no backup of its own.
- Ollama runs as the `ollama` service and computes the embeddings with
  `nomic-embed-text`, on the CPU. The model is pulled into the `ollama_data`
  volume on the first start; the service is healthy once the model is there.
  It is only reachable from the Compose network.
- The assistant's language model, `openai/gpt-oss-120b` served by Cerebras,
  is called through the Hugging Face Inference Providers router
  (`router.huggingface.co`): the VPS runs no model of its own for the answers.
- Users sign in with Google on the client, which sends the Google ID token as
  `Authorization: Bearer <token>`. The API checks it against Google's keys,
  found through OpenID Connect discovery and cached, and keeps only its `sub`
  as the owner of a chat. `OIDC_AUDIENCE` in the VPS `.env` is the OAuth
  client id of the Google web client, public, not a secret; `compose.prod.yaml`
  passes it to the `php` service and refuses to start without it.

### Application secrets

Application secrets (`HUGGINGFACE_API_KEY`) live encrypted in the Symfony
secrets vault, `config/secrets/prod/`, committed and shipped in the image.
`APP_SECRET` is derived from the decryption key by Symfony.

- Add or change a secret from a workstation, then commit and deploy, no SSH
  needed:

  ```sh
  docker compose exec -u nonroot php bin/console secrets:set <NAME> --env=prod
  ```

- The decryption key, `config/secrets/prod/prod.decrypt.private.php`, is
  git-ignored and excluded from the image by `.dockerignore`. It is backed up
  in a password manager. The VPS receives it base64-encoded as
  `SYMFONY_DECRYPTION_SECRET` in its `.env` (`chmod 600`, owned by the deploy
  user):

  ```sh
  php -r 'echo base64_encode(require "config/secrets/prod/prod.decrypt.private.php");'
  ```

- Rotate the keys with `secrets:generate-keys --rotate --env=prod`, commit the
  re-encrypted secrets and update `SYMFONY_DECRYPTION_SECRET` on the VPS.
  Rotating changes the derived `APP_SECRET`, which invalidates what it signed.
- `HUGGINGFACE_API_KEY` is a fine-grained Hugging Face token allowed to make
  calls to Inference Providers on behalf of the organization that pays them.
  `HUGGINGFACE_BILL_TO` in the VPS `.env` names that organization: every
  request then carries `X-HF-Bill-To` and spends its prepaid credits, with
  automatic recharge off. Left empty, the header is not sent and Hugging Face
  bills the owner of the token.

### Documentation index

The index is built once per Symfony version with:

```sh
docker compose -f compose.yaml -f compose.prod.yaml exec php bin/console app:documentation:index 8.2
```

The command downloads the `symfony/symfony-docs` branch of that version from
GitHub into `var/documentation/`, splits every `.rst` file into section
chunks, vectorizes them through Ollama and stores them in the
`ai_documentation` table. Running it again for the same version replaces that
version's chunks in one transaction: the previous index keeps answering until
the new one is committed. Run it after the first deployment, whenever the documentation
should be refreshed, and for every indexed version when a release changes how
chunks are built (their text, titles or addresses).

In dev, add `--no-debug`. In debug mode, the Symfony AI traceable platform and
store keep every batch in memory for the profiler, and the command runs out of
memory before the end:

```sh
docker compose exec php bin/console app:documentation:index 8.2 --no-debug
```

### Releases

On every push to `main`, `.github/workflows/release.yml` runs release-please. It
reads the Conventional Commits since the last release and opens or updates a
release pull request that writes the new version to
`.release-please-manifest.json` and adds its release notes to `CHANGELOG.md`.
Merging that pull request tags the commit it lands on `main` as `v<version>` and
publishes the GitHub release. Until 1.0.0, a breaking change bumps the minor
version (`bump-minor-pre-major` in `release-please-config.json`). The workflow
uses the default `GITHUB_TOKEN`, so the repository must allow GitHub Actions to
create pull requests, and nothing it pushes or creates starts another workflow:
CI does not run on the release pull request, and the tag triggers nothing.

### Public mirror

Each release is also published to the public repository
[momito69/manuel](https://github.com/momito69/manuel), so the article's readers can
check out the code of each delivered step without the private history. When
release-please has created a release, the `public-mirror` job of `release.yml` calls
`.github/workflows/public-mirror.yml`, which runs
`.github/scripts/publish-public-mirror.sh` with the new tag:

1. It exports the tag with `git archive --worktree-attributes`, from a checkout of
   `main`: the exclusions of the current `.gitattributes` apply to every tag, older ones
   included.
2. It stops if the archive holds `.github`, `.githooks`, `docs/agents` or
   `config/secrets`, or matches the leak search the script carries.
3. It adds one commit `Release <tag>` on top of the mirror's `main`, authored by the
   noreply identity of `momito69`, tags it with the same name, and pushes both.

A tag the mirror already has is skipped, and a tag older than the mirror's newest one is
refused. The mirror refuses force pushes, so nothing is ever rewritten there. To publish
or replay a tag by hand, run the workflow from the Actions tab, or:

```sh
gh workflow run public-mirror.yml -f tag=v0.1.0
```

The workflow pushes over SSH with the mirror's deploy key, whose private half is the
Actions secret `PUBLIC_MIRROR_DEPLOY_KEY`. `.github/scripts/test-publish-public-mirror.sh`
tests the script against throwaway repositories; the CI lint job runs it.

### Deploy flow (to implement with the first release)

Runs once release-please has created a release. Its `v*` tag, pushed with
`GITHUB_TOKEN`, starts no workflow: the deploy is either a job of `release.yml`
gated on the action's `release_created` output, or the action gets a PAT or
GitHub App token so that the tag triggers it.

1. Build the `frankenphp_prod` target and push it to GHCR as `<version>` and
   `latest` (the job in `.github/workflows/docker.yml` with `push: true`).
2. SSH into the VPS (secrets `VPS_HOST`, `VPS_USER`, `VPS_SSH_KEY`, a key
   dedicated to deployment) and run:

   ```sh
   cd /srv/manuel
   docker compose -f compose.yaml -f compose.prod.yaml pull
   docker compose -f compose.yaml -f compose.prod.yaml up -d --wait
   docker image prune -f
   ```

3. On start, `frankenphp/docker-entrypoint.sh` waits for the database and runs
   `doctrine:migrations:migrate`, so no separate migration step is needed.

Rollback: re-run the workflow on the previous tag, or retag the previous image
as `latest` and run the same `pull` / `up` commands.

The GHCR package is private by default: either make it public or run a one-off
`docker login ghcr.io` on the VPS with a read-only token.

## Client: one Expo code base for web, Android and iOS

- Separate Git repository, `momito69/manuel-app`. React Native with Expo (TypeScript, Expo Router)
  was chosen because Manuel is an application (ask, by text or voice, and read
  or listen to the answer), used mostly on a phone, not a content site. Expo
  covers iOS, Android and the browser from the same code, with a real DOM on
  the web (light first load, normal browser behaviours, indexable if ever
  needed).
- Delivery order, cheapest first:
  1. **Web** at `manuel.momito.app`: `npx expo export --platform web`,
     published to Cloudflare Pages by a GitHub Actions workflow in the client
     repository. Free, no store, works on iPhone too.
  2. **Android** on Google Play (25 $ once). Built with EAS Build, or locally
     with Android Studio and a USB-connected phone or the emulator.
  3. **iOS** on the App Store (99 $ per year). Built with EAS Build, which
     provides the macOS machine since development happens on Ubuntu (free tier
     with a monthly quota, paid beyond).
- Voice input stays on the device, behind a port in the client with one
  adapter per platform: `expo-speech-recognition` (community module) on
  Android and iOS, the Web Speech API in the browser. Text-to-speech with
  `expo-speech`, microphone access with `expo-audio`. The API only ever
  receives text, so the assistant contract does not change. Web caveats:
  Firefox has no Web Speech API (Chrome, Edge and Safari do), Chrome sends the
  audio to Google, HTTPS and a microphone permission are required, and
  continuous listening stops after a short silence. Fallback if browser
  coverage or quality is not enough: record the audio with `expo-audio`,
  upload it to a dedicated API endpoint and transcribe it server-side through
  Symfony AI Platform (OpenAI Whisper bridge, or Mistral Voxtral). Costs per
  audio minute and adds latency, so only when needed.
- Transcription starts from a push-to-talk button, no wake word.
- CORS on the API is needed for the **web build only**; native apps are not
  subject to it. `nelmio/cors-bundle` allows the origins matching the
  `CORS_ALLOW_ORIGIN` regex, `^http://localhost:8081$` (the Expo web dev
  server) by default. In production it is set in the VPS `.env`, which
  `compose.prod.yaml` passes to the `php` service, to
  `^https://manuel\.momito\.app$`. Compose refuses to start without it, since
  an empty regex matches every origin.
- Local development against the API: the phone reaches the Docker API through
  the workstation's LAN IP (the Android emulator through `10.0.2.2`). Android
  refuses cleartext HTTP by default and does not trust Caddy's self-signed
  certificate, so in dev allow cleartext in the debug build and serve the API
  in plain HTTP with `SERVER_NAME=:80` in `.env.local`.

## Rejected options

- **FrankenDeploy** (evaluated 2026-09-27, v0.16.4): would replace the
  symfony-docker layout (`Dockerfile`, `compose*.yaml`, `frankenphp/`) with its
  own generated files, announces PHP 8.2–8.4 only, and is still 0.x with
  breaking changes between minor versions. Revisit if it reaches 1.0 or if the
  manual flow above becomes painful: it brings blue-green deploys, rollback and
  a database dump before each migration.
- **Flutter** (chosen 2026-09-27, replaced by Expo on 2026-09-29): same
  one-code-base promise and slightly simpler for a voice chat (one canvas
  renderer everywhere, first-party speech plugins), but it means learning Dart,
  which serves nothing else, while TypeScript is a skill to acquire anyway. Its
  web build also renders to a canvas: no indexable HTML, a few MB on first
  visit, no browser find-in-page.
- **Angular web front**, then **Angular + Ionic + Capacitor** for mobile: a
  web page in a WebView with an extra layer for microphone and speech access.
  Kept as the pragmatic choice while the web was the priority; dropped on
  2026-09-27 when the client became mobile-first. Native Swift + Kotlin means
  two code bases for one person.
- **Front on the VPS** through `CADDY_EXTRA_CONFIG`: works, but couples the
  client deployment to the API's Compose files on the server.
- **Object storage** for audio samples: not needed at the current volume.
- **Wake word "OK Manuel"** (evaluated 2026-09-29): a push-to-talk button is
  simpler. It would only have worked with the app in the foreground anyway
  (iOS forbids background microphone use for this, browsers throttle
  background tabs), with a local detector such as Porcupine (Picovoice).
- **A second app on the same VPS** would need a shared reverse proxy in front
  of the containers, since the FrankenPHP Caddy binds ports 80 and 443. Not a
  concern while Manuel is alone on the machine.
