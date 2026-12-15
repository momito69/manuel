# Changelog

## [0.1.2](https://github.com/momito69/manuel-api/compare/v0.1.1...v0.1.2) (2026-12-15)


### Miscellaneous Chores

* release 0.1.2 ([1105261](https://github.com/momito69/manuel-api/commit/1105261b3bcf96efcd4249f872a2bdec5d190929))

## [0.1.1](https://github.com/momito69/manuel-api/compare/v0.1.0...v0.1.1) (2026-12-15)


### Miscellaneous Chores

* release 0.1.1 ([8a747c2](https://github.com/momito69/manuel-api/commit/8a747c2dbb01035ab2da9a958c9349375fc481fd))

## 0.1.0 (2026-12-14)


### ⚠ BREAKING CHANGES

* **chat:** let the client generate the id of a message
* **chat:** let the client generate the id of a chat
* **chat:** GET /api/v1/chats returns 20 chats by default instead of all of them; follow next for the rest.
* **chat:** /api/v1/conversations is now /api/v1/chats.

### Features

* **assistant:** answer in the user's language ([ff3a9b3](https://github.com/momito69/manuel-api/commit/ff3a9b356c9547e5bfbc54954c07f4a2861c01ee))
* **assistant:** expose POST /api/chat through the Assistant module ([49142b0](https://github.com/momito69/manuel-api/commit/49142b0d6b3cda9bba9e48dfd514418954ecf5c1))
* **bus:** return the handler result from CommandBus::command() ([01b0a99](https://github.com/momito69/manuel-api/commit/01b0a99f1dbe2ee034787a192bb882b05da00f1a))
* **chat:** give a chat a title ([c344eff](https://github.com/momito69/manuel-api/commit/c344eff8b03a5d49e632fbb6623fef17d8a5e909))
* **chat:** let the client generate the id of a chat ([5d3671f](https://github.com/momito69/manuel-api/commit/5d3671f9d6711b3916f90295960a46bda8ac64e7))
* **chat:** let the client generate the id of a message ([7575a80](https://github.com/momito69/manuel-api/commit/7575a808436b928621ed668c0b3b662ad2db7a8c))
* **chat:** paginate the list of chats ([34a53ef](https://github.com/momito69/manuel-api/commit/34a53ef8166c5c30d7ce0f11665d7a69ccd804f8)), closes [#81](https://github.com/momito69/manuel-api/issues/81)
* **chat:** pin a chat ([6c407af](https://github.com/momito69/manuel-api/commit/6c407af770145b88de177d47b3d11709740af0d3)), closes [#84](https://github.com/momito69/manuel-api/issues/84)
* **chat:** read a chat on its own ([ff1efa0](https://github.com/momito69/manuel-api/commit/ff1efa0e73ba5b3d21beb1715472c08ffd793baa))
* **chat:** record when a chat was last changed ([7fa1043](https://github.com/momito69/manuel-api/commit/7fa1043e90946f263f3a8506380b084b99d06880)), closes [#85](https://github.com/momito69/manuel-api/issues/85)
* **chat:** rename a chat ([#97](https://github.com/momito69/manuel-api/issues/97)) ([774a837](https://github.com/momito69/manuel-api/commit/774a8379f5ee9d108603ca99825e9838bbcfae7c))
* **conversation:** answer from the excerpts found when the search limit is reached ([7a68f7f](https://github.com/momito69/manuel-api/commit/7a68f7fa53ff3c79c1d51bf41f9a736af6c2fcb5))
* **conversation:** answer with gpt-oss-120b on Cerebras ([a7aa333](https://github.com/momito69/manuel-api/commit/a7aa333a8a5b627122abce07c8074bb4e62ab2e7))
* **conversation:** answer with Qwen3 through Hugging Face ([4ae10ce](https://github.com/momito69/manuel-api/commit/4ae10ce5fa818c437809c3c627c7fe16d49d36b6))
* **conversation:** ask the user to choose when a question is vague ([73ce5f3](https://github.com/momito69/manuel-api/commit/73ce5f3b238e2bd66a5fc19050a6fb16713d7b21)), closes [#18](https://github.com/momito69/manuel-api/issues/18)
* **conversation:** create a conversation ([c50d713](https://github.com/momito69/manuel-api/commit/c50d7133c455ee2fecae64aa6ceaa072b89199f1))
* **conversation:** delete a conversation ([4a46c41](https://github.com/momito69/manuel-api/commit/4a46c41b292ad9f9a507cb76663d2089c8a494eb)), closes [#24](https://github.com/momito69/manuel-api/issues/24)
* **conversation:** documentation search tool for the agent ([fc8e66b](https://github.com/momito69/manuel-api/commit/fc8e66b54cc4708d848b47880fa80c770913fc9b))
* **conversation:** identify the user with OpenID Connect ([#38](https://github.com/momito69/manuel-api/issues/38)) ([f204f74](https://github.com/momito69/manuel-api/commit/f204f743ad19a8687e4006cab58c70a534c52f8a))
* **conversation:** keep the conversation across messages ([f1c2a14](https://github.com/momito69/manuel-api/commit/f1c2a1488ba2f74fe863704513ce4f50bc21a1e0))
* **conversation:** keep the conversation history stable up to a threshold ([28d4d45](https://github.com/momito69/manuel-api/commit/28d4d4563405c46877a5dd99fbc615be205590a6))
* **conversation:** let the agent search the documentation ([fe199a1](https://github.com/momito69/manuel-api/commit/fe199a1dddd4a7646f27349fe9d08dfa89d49e2e))
* **conversation:** list the conversations and the messages of the user ([73d5151](https://github.com/momito69/manuel-api/commit/73d5151a7ba7a436f6987acb33308b99e7420f7c))
* **conversation:** read the reply sources from the agent ([fa25ddf](https://github.com/momito69/manuel-api/commit/fa25ddff4de24161532927bef729aa625d562dd8))
* **conversation:** reply with a Reply carrying its sources ([c50059a](https://github.com/momito69/manuel-api/commit/c50059aa933f70b684fa314d02dacdee80154f69))
* **conversation:** return the reply sources over HTTP ([6244065](https://github.com/momito69/manuel-api/commit/62440657fc37e76a3db9b3e71f5e1f1eeae2550b))
* **deploy:** pass the production CORS origin to the API ([#73](https://github.com/momito69/manuel-api/issues/73)) ([4ae504f](https://github.com/momito69/manuel-api/commit/4ae504fbb1e21f927494a92cec4e32ecff56ad2f)), closes [#72](https://github.com/momito69/manuel-api/issues/72)
* **documentation:** advertise the Manuel icon in the MCP server info ([6eceb2a](https://github.com/momito69/manuel-api/commit/6eceb2aff0d770cf59da9bc9417b9589b3731ad8))
* **documentation:** advertise the MCP server as Manuel ([b200f2d](https://github.com/momito69/manuel-api/commit/b200f2de73c7f8bf58aa48615f22035c99cb1c86)), closes [#118](https://github.com/momito69/manuel-api/issues/118)
* **documentation:** ai_documentation pgvector table ([fa10f43](https://github.com/momito69/manuel-api/commit/fa10f43a618584d3663a070cd3867048120755e5))
* **documentation:** app:documentation:update console command ([8d4c6d0](https://github.com/momito69/manuel-api/commit/8d4c6d0976e27b82b2030db57c73871c6097f926))
* **documentation:** configure the vectorizer, store and indexer ([520afdd](https://github.com/momito69/manuel-api/commit/520afdd131e513080f455829a630fe59b5add498))
* **documentation:** domain ports and DocumentationChunk ([171473e](https://github.com/momito69/manuel-api/commit/171473e14aa242cc3e69bece77b27ee88a048797))
* **documentation:** download the documentation from GitHub ([4e9fa0e](https://github.com/momito69/manuel-api/commit/4e9fa0e5c22acd5a933cf0146af896d6a1051534))
* **documentation:** drop excerpts far from the closest one ([5058c56](https://github.com/momito69/manuel-api/commit/5058c562a7158b644def560d7b4fa295a09d5e51)), closes [#123](https://github.com/momito69/manuel-api/issues/123)
* **documentation:** expose the documentation search as an MCP server ([c69ab97](https://github.com/momito69/manuel-api/commit/c69ab979908125fdc0ba6fba47049d5fe2ed6ff6))
* **documentation:** filter the documentation search by component ([#130](https://github.com/momito69/manuel-api/issues/130)) ([d0bae4b](https://github.com/momito69/manuel-api/commit/d0bae4b4df5e622840096dd93b6d1cd2f96822f3)), closes [#128](https://github.com/momito69/manuel-api/issues/128)
* **documentation:** pgvector index and search adapters ([d9f683d](https://github.com/momito69/manuel-api/commit/d9f683d66c260bf3d30910b66b5ab0ffa9a559cd))
* **documentation:** read RST section chunks from a symfony-docs tree ([d43318b](https://github.com/momito69/manuel-api/commit/d43318b785653c719f525efff5ca199d4fbbb472))
* **documentation:** return only excerpts close to the question ([f0bb32c](https://github.com/momito69/manuel-api/commit/f0bb32c916c83104460c1c5b70ae2d10e18b2ffb)), closes [#120](https://github.com/momito69/manuel-api/issues/120)
* **documentation:** tell the client what to do when nothing matches ([ef03034](https://github.com/momito69/manuel-api/commit/ef03034f3e98f30765cb764d96a1786816e5f5ae)), closes [#124](https://github.com/momito69/manuel-api/issues/124)
* **documentation:** tell the client when to search the documentation ([8c8717f](https://github.com/momito69/manuel-api/commit/8c8717f8e25e2bffd21466f72121414d9df9f2e4))
* **documentation:** UpdateDocumentationCommand and handler ([8677e1d](https://github.com/momito69/manuel-api/commit/8677e1d12fa2dc47c201a132f9eccff2185924a6))
* integrate Symfony AI agent (Anthropic) with secrets vault ([ef8ae45](https://github.com/momito69/manuel-api/commit/ef8ae4580252d74ada9bf1098ae3453c116b91e5))
* let the assistant search the version the user asks about ([091dee4](https://github.com/momito69/manuel-api/commit/091dee44251e7432aca058edf43d9672edef1b85)), closes [#160](https://github.com/momito69/manuel-api/issues/160)
* let the MCP client ask for a broad search ([932862a](https://github.com/momito69/manuel-api/commit/932862a8c08a62a4c12c589150b05d0939d2890d))
* link each chunk to the anchor of its section ([cf2f530](https://github.com/momito69/manuel-api/commit/cf2f530ab74d3fbeba0a970e843829f229f831ba))
* modular hexagonal layout with typed CQRS buses ([1aa4699](https://github.com/momito69/manuel-api/commit/1aa46996b0f622c7bb2d88164c0c40df2c2263cc))
* **security:** allow the web client with CORS ([#71](https://github.com/momito69/manuel-api/issues/71)) ([0a12e75](https://github.com/momito69/manuel-api/commit/0a12e7524d0df8447fb36366424e0b89db47ef93)), closes [#69](https://github.com/momito69/manuel-api/issues/69)


### Bug Fixes

* **chat:** answer an invalid token with a problem ([432feba](https://github.com/momito69/manuel-api/commit/432feba93360ef6f5964bae3c24420c6befc65d5)), closes [#86](https://github.com/momito69/manuel-api/issues/86)
* **chat:** keep the title of a chat as it is sent ([#99](https://github.com/momito69/manuel-api/issues/99)) ([2d9f4b4](https://github.com/momito69/manuel-api/commit/2d9f4b43938a3d08350f270ca3860f3890289117)), closes [#98](https://github.com/momito69/manuel-api/issues/98)
* **conversation:** answer 429 when the language model is rate limited ([1830fa5](https://github.com/momito69/manuel-api/commit/1830fa50c37638eac27f80f93b18b69dffebab77))
* **conversation:** answer instead of failing when the tool call limit is reached ([43e1f9c](https://github.com/momito69/manuel-api/commit/43e1f9cfed340680a4c1a2f2138a0284dd0b5ea3))
* **conversation:** keep Symfony out of the documentation search queries ([370aacc](https://github.com/momito69/manuel-api/commit/370aacc380891ee4df892143b94be19df5735513))
* **deps:** bump doctrine/doctrine-bundle from 3.3.4 to 3.4.1 ([740370e](https://github.com/momito69/manuel-api/commit/740370e047400ce53827865ab3ecfdf792ada7df))
* **deps:** bump doctrine/doctrine-bundle from 3.4.1 to 3.4.2 ([2c79925](https://github.com/momito69/manuel-api/commit/2c799254d0909c6e2543b6238b6e007d74b464b2))
* **deps:** bump doctrine/orm from 3.7.6 to 3.8.0 ([4fa333b](https://github.com/momito69/manuel-api/commit/4fa333bbfefb7134834526c1626d4138bc8ec29c))
* **deps:** bump phpstan/phpdoc-parser from 2.4.1 to 2.5.1 ([eabed4b](https://github.com/momito69/manuel-api/commit/eabed4b275e24a50776799547e4267c3e591149b))
* **deps:** bump phpstan/phpdoc-parser from 2.5.1 to 2.6.1 ([3e66319](https://github.com/momito69/manuel-api/commit/3e66319fceedba50f0c55547fd127f055a7c1420))
* **deps:** bump twig/twig from 3.30.0 to 3.31.1 ([ac71357](https://github.com/momito69/manuel-api/commit/ac713571eb2bae5eeb4d2496087d53931fcf2eb4))
* **deps:** bump web-token/jwt-library from 4.2.4 to 4.2.5 ([b34ec8c](https://github.com/momito69/manuel-api/commit/b34ec8c5ded92e6210b5431a64dba814449b546a))
* **deps:** bump web-token/jwt-library from 4.2.5 to 4.2.7 ([360c18e](https://github.com/momito69/manuel-api/commit/360c18e987358a890f7d11596f6837d08f0b3e47))
* **deps:** bump web-token/jwt-library from 4.2.7 to 4.3.0 ([7a4932f](https://github.com/momito69/manuel-api/commit/7a4932fca7639c7a5d90aa35486552807c3a0e62))
* **deps:** upgrade Symfony to 8.1.11 for the security advisories ([d39208f](https://github.com/momito69/manuel-api/commit/d39208f7577716fd82d2cd17e4f628c333a3ea87)), closes [#41](https://github.com/momito69/manuel-api/issues/41)
* **deps:** upgrade web-token/jwt-library to 4.3.1 ([6c0434d](https://github.com/momito69/manuel-api/commit/6c0434d13cbedf0bae2ca64a1a325f9ac7efb21c))
* **docker:** migrate the Mercure hub config to Mercure 1.0 ([8169f16](https://github.com/momito69/manuel-api/commit/8169f16b24ae1994b6325b44ce26ad66a1b23165))
* ignore the chunks without a version when finding the latest one ([158b7c3](https://github.com/momito69/manuel-api/commit/158b7c3ce659c16dcbe124b75ddbf8e4d4d203bc))
* keep the search of a version accurate when several versions are indexed ([86cc1f6](https://github.com/momito69/manuel-api/commit/86cc1f6b5ce92f57b5e6a1b7a49869ba3b09618e))
* let Claude Code pass a version and answer unindexed versions by other means ([a41f6c9](https://github.com/momito69/manuel-api/commit/a41f6c9e15a19bb073a75005b448de584a62d336)), closes [#165](https://github.com/momito69/manuel-api/issues/165)
* search the latest indexed version and say chunk instead of excerpt ([bc5f268](https://github.com/momito69/manuel-api/commit/bc5f268a4886d9a5a4cf2e22cf451087adf49793))
* **security:** make only the API doc routes public ([440ca51](https://github.com/momito69/manuel-api/commit/440ca51198974758a68e383a4f599df90947a8d0)), closes [#65](https://github.com/momito69/manuel-api/issues/65)
* set the OIDC JWT type check and finish the Symfony 8.2 upgrade ([e76de07](https://github.com/momito69/manuel-api/commit/e76de07c1d6fbfa39395098d19e6ac80d6f3c07f))
* stop naming the billing organization in the committed defaults ([b3f272c](https://github.com/momito69/manuel-api/commit/b3f272c4295dab61b86b9115246e4a3cf4dd51c4)), closes [#190](https://github.com/momito69/manuel-api/issues/190)


### Code Refactoring

* **chat:** rename the conversation capability to chat ([2ae39e3](https://github.com/momito69/manuel-api/commit/2ae39e3a3cfeff52486629906111a7d6f9f883a9)), closes [#80](https://github.com/momito69/manuel-api/issues/80)
