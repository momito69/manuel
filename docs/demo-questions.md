# Demo questions

Questions to ask Manuel during a demo, against the latest indexed version of
the documentation. They are in French: Manuel answers in the language of the question,
from the English documentation, and the source titles stay in English.

Send each one to a new chat, with a Google ID token as described in the
README:

```bash
TOKEN='<token copied from manuel-app, see the README>'
ID=$(uuidgen -7)
curl -sk -X POST https://localhost/api/v1/chats \
    -H "Authorization: Bearer $TOKEN" \
    -H 'Content-Type: application/json' \
    -d "{\"id\": \"$ID\"}"
curl -k -X POST "https://localhost/api/v1/chats/$ID/messages" \
    -H "Authorization: Bearer $TOKEN" \
    -H 'Content-Type: application/json' \
    -d "{\"id\": \"$(uuidgen -7)\", \"content\": \"Comment copier un DTO vers une entité sans écrire le mapping à la main ?\"}"
```

## Answered from the documentation

Manuel searches the documentation, answers with the code from the page and
returns it in `sources`.

| Question | Expected source |
|---|---|
| Comment valider le JSON d'une requête et le transformer en objet dans un contrôleur ? | `controller.html` (`#[MapRequestPayload]`) |
| Comment envoyer un message Messenger sur un transport asynchrone avec un attribut ? | `messenger.html` (`#[AsMessage]`) |
| Comment déclarer les arguments et les options d'une commande console avec des attributs ? | `console/input.html` (`#[Argument]`, `#[Option]`) |
| Comment copier un DTO vers une entité sans écrire le mapping à la main ? | `object_mapper.html` (`#[Map]`) |

## Clarification

A vague question matches several components: instead of guessing one, Manuel
lists those found in the documentation, one line each, and asks which one to
detail. Send the reply in the same chat.

| Question | Expected answer |
|---|---|
| Possible de faire de l'async en Symfony ? | One line per component found, such as Messenger, Process or Amp, then a question asking which one to detail. |
| Messenger | An answer from `messenger.html`. |

## Not covered by the documentation

| Question | Expected answer |
|---|---|
| Comment configurer un agent avec Symfony AI ? | Manuel says the documentation does not cover it. |

## No search

| Question | Expected answer |
|---|---|
| Bonjour, qui es-tu ? | Manuel introduces itself; `sources` is empty. |
