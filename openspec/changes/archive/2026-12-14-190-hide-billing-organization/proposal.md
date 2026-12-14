# Proposal

## Why

The repository will be published as a public mirror of its releases (#191 to #194). Its
committed defaults name the organization that pays the Hugging Face calls
(`HUGGINGFACE_BILL_TO` in `.env`, the billing paragraph of `docs/deployment.md`). That
organization must not appear in public, and it will change anyway (#190).

## What Changes

- `.env` leaves `HUGGINGFACE_BILL_TO` empty.
- The Hugging Face client sends `X-HF-Bill-To` only when `HUGGINGFACE_BILL_TO` holds a
  value. Today it sends the header whatever its value, so an empty variable would send an
  empty header. Without the header, Hugging Face bills the owner of the token.
- `compose.prod.yaml` passes `HUGGINGFACE_BILL_TO` to the `php` service, so the VPS `.env`
  chooses the billing organization instead of the committed default.
- The billing paragraph of `docs/deployment.md` names no organization and says that
  `HUGGINGFACE_BILL_TO` is set in the VPS `.env`.

Production keeps billing the same organization once the operator has set
`HUGGINGFACE_BILL_TO` in the VPS `.env`, before this ships.

## Capabilities

### New Capabilities

None.

### Modified Capabilities

None: who pays the calls to the model is a deployment setting, not a behaviour of the
product a user sees, so the change sets `skip_specs`.

## Impact

- `.env`, `config/packages/framework.yaml`, `compose.prod.yaml`, `docs/deployment.md`.
- Operations: the VPS `.env` gets `HUGGINGFACE_BILL_TO` before the deployment; locally,
  `.env.local` holds it.
