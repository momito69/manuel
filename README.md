# Manuel API

Manuel answers questions about Symfony from its official documentation. This
repository holds its API, a Symfony application run with
[symfony-docker](https://github.com/dunglas/symfony-docker). Where each part
runs in production is described in [docs/deployment.md](docs/deployment.md).

## Local setup

Requirements: Docker with Compose. Calling the API also takes a Google ID token
(see [Calling the API](#calling-the-api)); searching from an MCP client does
not.

1. Start the stack (PHP, Postgres, Ollama). Ollama pulls the embedding model on
   its first start, the stack is ready once it is healthy:

   ```sh
   docker compose up -d --wait
   ```

   If another stack already uses port 5432, publish Postgres on another port.
   Compose reads `POSTGRES_PORT` from the shell, not from `.env.local`:

   ```sh
   POSTGRES_PORT=5433 docker compose up -d --wait
   ```

2. Give the language model its key: put your own Hugging Face key in
   `.env.local`:

   ```sh
   HUGGINGFACE_API_KEY=hf_...
   ```

   In the private repository, the dev vault already holds one: copy
   `config/secrets/dev/dev.decrypt.private.php` from a teammate instead.

3. Create the dev and test databases and their schema. The PHP container
   already migrates the dev database when it starts; run the migrations again
   after pulling new ones:

   ```sh
   docker compose exec -u nonroot php bin/console doctrine:database:create --if-not-exists
   docker compose exec -u nonroot php bin/console doctrine:migrations:migrate --no-interaction
   docker compose exec -u nonroot php bin/console --env=test doctrine:database:create --if-not-exists
   docker compose exec -u nonroot php bin/console --env=test doctrine:migrations:migrate --no-interaction
   ```

4. Index the Symfony documentation the assistant searches:

   ```sh
   docker compose exec php bin/console app:documentation:index 8.2 --no-debug
   ```

   The version is the name of a symfony-docs branch. The assistant searches the
   version the user names, or else the latest version indexed; for a version
   that is not indexed, it answers from its own knowledge and says so.

5. In the private repository, enable the versioned pre-commit hook (lint and
   static analysis), and make `git blame` skip the mechanical commits listed in
   `.git-blame-ignore-revs`:

   ```sh
   git config core.hooksPath .githooks
   git config blame.ignoreRevsFile .git-blame-ignore-revs
   ```

## Calling the API

The routes, request bodies, responses and errors are described with OpenAPI:
browse them on `https://localhost/api/v1/doc`, or generate client types from
`https://localhost/api/v1/doc.json`. Both are public.

Every other route under `/api` requires a Google ID token, as in production.
Any client can call the API, but it accepts only the ID tokens that Google
issued to the OAuth client whose id is `OIDC_AUDIENCE`. In `.env`, that is the
web client of Manuel (public, not a secret); to call the API yourself, use your
own:

1. In the Google Cloud console, create an OAuth client ID of type "Web
   application", and put its id in `.env.local`:

   ```sh
   OIDC_AUDIENCE=<client id>.apps.googleusercontent.com
   ```

   The FrankenPHP workers keep the environment they started with: restart them
   after changing `OIDC_AUDIENCE`:

   ```sh
   docker compose exec php curl -s -X POST http://localhost:2019/frankenphp/workers/restart
   ```

2. Take an ID token for that client, valid for one hour, with any OAuth tool.
   With the [OAuth 2.0 Playground](https://developers.google.com/oauthplayground):
   add `https://developers.google.com/oauthplayground` to the redirect URIs of
   your client, tick "Use your own OAuth credentials" in the settings, authorize
   the `openid` and `email` scopes, exchange the code, and copy the `id_token`.
   While the OAuth consent screen is in testing, only the Google accounts listed
   as its test users can sign in.

3. Send it as a bearer token, from Postman (Authorization, Bearer Token) or
   curl:

   ```sh
   curl -k -X POST https://localhost/api/v1/chats -H "Authorization: Bearer <token>" \
       -H 'Content-Type: application/json' -d "{\"id\": \"$(uuidgen -7)\"}"
   ```

   The client chooses the id of the chat, a UUID version 7 (`uuidgen -7` needs
   util-linux 2.41 or later).

The API is served on `https://localhost` with a self-signed certificate: turn
off the certificate verification of your client, or trust Caddy's authority.
Every question asked in a chat is a paid call to the language model.

## Searching from an MCP client

Manuel also exposes its documentation search as an MCP server, so that Claude,
Cursor or PhpStorm search the documentation and answer with their own model.
It offers one tool, `search_documentation`, which takes a question, an
optional Symfony version (the latest indexed one by default; a version that
is not indexed tells the client to find the answer by its own means) and an
optional component, and returns the closest chunks with the URL of their page:
at most 5, or at most 15 when the optional scope is `broad` instead of
`precise`, to survey a topic rather than look up one name or option.
A component such as `messenger` or `form` restricts the search to its pages:
`<name>.rst`, `components/<name>.rst` and the `<name>/` and
`components/<name>/` folders, the name taken in the singular and the plural.

The server runs over stdio: the client starts it as a child process inside the
PHP container. It needs the stack running and the documentation indexed (steps
1, 3 and 4 above), not the language model key: no language model runs on
Manuel's side.

The command to give the client is:

```sh
docker compose --project-directory /path/to/manuel-api exec -T php bin/console mcp:server
```

`-T` matters: without it, Docker allocates a terminal that corrupts the
messages exchanged on stdio.

- Claude Code, for every project:

  ```sh
  claude mcp add --scope user manuel -- docker compose --project-directory /path/to/manuel-api exec -T php bin/console mcp:server
  ```

- Claude Desktop: Settings, Developer, Edit Config, then add the server to
  `claude_desktop_config.json` and restart the app. Desktop apps do not read the
  `PATH` of your shell, so give the absolute path of `docker` (`which docker`):

  ```json
  {
      "mcpServers": {
          "manuel": {
              "command": "/usr/bin/docker",
              "args": ["compose", "--project-directory", "/path/to/manuel-api", "exec", "-T", "php", "bin/console", "mcp:server"]
          }
      }
  }
  ```

`docker compose exec php bin/console debug:mcp` lists the tools the server
exposes.

## Tests and quality

```sh
docker compose exec -u nonroot php bin/phpunit
docker compose exec -u nonroot php composer lint
docker compose exec -u nonroot php composer cs:fix
docker compose exec -u nonroot php composer rector
docker compose exec -u nonroot php composer infection
```

`composer infection` mutates `src/` and runs the tests against each mutant; its
report is in `var/infection/`. The CI runs it on the lines a branch adds or modifies
against `main`, and annotates the escaped mutants on the pull request.

The tests never call Google nor the language model: they sign their tokens with
the test keyset of `.env.test` and use hand-written fakes.

The conventions of the project are written in [AGENTS.md](AGENTS.md).
