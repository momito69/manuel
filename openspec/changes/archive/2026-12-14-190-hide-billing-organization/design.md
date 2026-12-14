# Design

## Context

`config/packages/framework.yaml` declares the scoped client `huggingface.client` with
`X-HF-Bill-To: '%env(HUGGINGFACE_BILL_TO)%'`; `config/packages/ai_generic_platform.yaml`
hands it to the Hugging Face platform. HttpClient sends a header whose value is an empty
string as `X-HF-Bill-To: ` (`HttpClientTrait::normalizeHeaders()` keeps every value), so
emptying the variable alone is not enough.

## Decisions

### `default::` drops the header when the variable is empty

The header becomes `X-HF-Bill-To: '%env(default::HUGGINGFACE_BILL_TO)%'`. With an empty
fallback name, the `default` env processor returns `null` when the variable is empty or
missing (`EnvVarProcessor`), and HttpClient turns a `null` header value into no header
line. With a value, the header carries it. The setting stays in configuration, with no
class to maintain.

No unit test covers it: a kernel test cannot give the variable two values in one run.
Both cases are checked once by hand, through the application container.

### `compose.prod.yaml` passes the variable as optional

`HUGGINGFACE_BILL_TO: ${HUGGINGFACE_BILL_TO:-}` in the `environment` of `php`. Empty is a
valid setting (the token owner pays), so `:?` would refuse a legitimate deployment.

## Risks / Trade-offs

- [The VPS `.env` lacks the variable at deployment] → the token owner is billed instead of
  the organization, silently. Mitigation: the operator sets it before the deployment, and
  the pull request lists that step.

## Migration Plan

1. The operator adds `HUGGINGFACE_BILL_TO=<organization>` to the VPS `.env`.
2. Deploy the release that carries this change.
3. Rollback: redeploy the previous image; the committed default it carries still names
   the organization.
