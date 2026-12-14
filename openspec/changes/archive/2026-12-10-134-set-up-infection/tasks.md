# Tasks

## 1. Install and configure

- [x] 1.1 `composer require --dev infection/infection` as `nonroot`, allowing its `infection/extension-installer` plugin; check that `composer validate --strict` and `bin/console lint:container` still pass
- [x] 1.2 Write `infection.json5` with `src/` as the source, the text log and HTML report under `var/infection/`, and no `minMsi` yet
- [x] 1.3 Add the `composer infection` script, running Infection with `--threads=max` and `--initial-tests-php-options="-d xdebug.mode=coverage"`; verify that it runs inside the php container

## 2. First full run

- [x] 2.1 Run `composer infection` on `main`'s code and note the MSI, the covered MSI and the mutant counts
- [x] 2.2 Set `minMsi` in `infection.json5` a little under that MSI; verify that `composer infection` passes, and fails when `minMsi` is raised above the score
- [x] 2.3 Test the bounds of the constraints of `ListDocumentationChunksQuery`, `EvaluateDocumentationSearchQuery` and `ReferenceQuestionInput` with a validator built from the attributes, and drop the default limit of `EvaluateDocumentationSearchQuery`
- [x] 2.4 Test the input schema of `SearchDocumentationTool` from the SDK's `SchemaGenerator`, and have the `tools/list` test compare against it
- [x] 2.5 Kill the survivors of `ListDocumentationChunksQueryHandler`, `DocumentationSearchEvaluation`, `RstDocumentationChunker` and `DocumentationEvaluateCommand`; ignore in `infection.json5` the mutants that cannot change any behaviour, with their reason
- [x] 2.6 Set `minMsi` to 100 and verify that `composer infection` passes

## 3. CI

- [x] 3.1 In the "Tests" job, fetch the whole history, switch to `coverage: pcov`, and make `bin/phpunit` write `--coverage-xml` and `--log-junit` into `var/infection/coverage`
- [x] 3.2 Add the Infection step with `--threads=max --coverage=var/infection/coverage --skip-initial-tests --git-diff-lines --git-diff-base=origin/main`, skipped on `main`; verify with `lint:yaml .github/workflows`
- [x] 3.3 After the push, the "Tests" job runs Infection on the changed lines and passes

## 4. Documentation

- [x] 4.1 Say in `AGENTS.md` and in the "Tests and quality" section of `README.md` what `composer infection` does and that the CI runs it on the lines a branch changes
- [x] 4.2 Run `composer lint` and the whole suite
