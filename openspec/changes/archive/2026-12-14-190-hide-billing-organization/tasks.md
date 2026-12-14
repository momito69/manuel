# Tasks

## 1. Header only with a value

- [x] 1.1 Read `HUGGINGFACE_BILL_TO` through `default::` in the `X-HF-Bill-To` header of `huggingface.client` in `config/packages/framework.yaml`, and empty its default in `.env`; verify through the application container that an empty variable sends no `X-HF-Bill-To` header and a value sends it

## 2. Production and documentation

- [x] 2.1 Pass `HUGGINGFACE_BILL_TO: ${HUGGINGFACE_BILL_TO:-}` to the `php` service in `compose.prod.yaml`; verify with `docker compose -f compose.yaml -f compose.prod.yaml config` that the variable reaches `php`
- [x] 2.2 Rewrite the billing paragraph of `docs/deployment.md` without naming an organization: `HUGGINGFACE_BILL_TO` set in the VPS `.env` chooses who pays, empty means the token owner; verify that `git grep` finds the former billing organization nowhere

## 3. Integration

- [x] 3.1 Run `composer lint` and the whole suite; both pass

## Workflow follow-up

- Before the deployment, the operator adds `HUGGINGFACE_BILL_TO` to the VPS `.env` with the organization that pays today.
- After the deployment, one real question checks that the organization's credits are spent.
- Archive the change once the pull request is merged.
