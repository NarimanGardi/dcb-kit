# Changelog

## v0.4.0

Optional, composable resilience for production — all additive, nothing breaks.

- Add `RetryingTransport` — a `Transport` decorator that retries transient
  failures with exponential backoff. Retryability and the sleep are both
  injectable (`retryOn`, `sleeper`), so it's scoped to your errors and tests
  don't wait. Safe in front of charges because the `reference` is the carrier's
  idempotency key.
- Add `IdempotencyStore` (contract) + `InMemoryIdempotencyStore` +
  `IdempotentGateway` — replay a charge already completed under a reference
  instead of charging again. Failed charges are not remembered, so they can be
  retried.
- Add `WebhookHandler` — resolve the carrier, verify the raw body, decode, and
  parse an incoming webhook in one call. Throws `InvalidCallbackSignatureException`
  / `MalformedCallbackException` for the unhappy paths.

## v0.3.0

Makes a config-defined carrier handle the things that actually vary between
carriers — authentication, signature scheme, and response/callback shape.

- Add pluggable **authentication** (`Authentication` contract + `BearerAuth`,
  `ApiKeyAuth`, `BasicAuth`, `QueryKeyAuth`, `NoAuth`) applied to outgoing requests.
- Add pluggable **callback verification** (`CallbackVerifier` contract +
  `HmacVerifier`, `NoVerification`).
- `HttpCarrierGateway` field names now accept **dot paths** (e.g.
  `data.transaction.id`) for renamed/nested response and callback bodies, plus a
  configurable `successField`.
- Add `CarrierManager::fromArray()` — build every carrier from one config array
  (base URL, auth, verifier, status map, field names), no per-carrier code.

### Breaking

- `CarrierGateway::verifyCallback()` now takes the **raw request body**
  (`verifyCallback(string $rawBody, string $signature)`), not the decoded array —
  carriers sign the bytes they send, so re-encoding a parsed array could fail to
  match. Decode separately for `parseCallback()`.
- `HttpCarrierGateway` now takes a required `verifier:` (a `CallbackVerifier`)
  instead of a `secret:` string; pass `new HmacVerifier($secret)` for the old
  behavior.
- The `Transport` contract gained a `$headers` argument
  (`request(string $method, string $url, array $payload, array $headers = [])`)
  so auth strategies can attach headers; implementations must add the parameter.

## v0.2.0

- Add `HttpCarrierGateway` — configure a carrier from a base URL, a `Transport`,
  a `StatusMap` and field names instead of writing a class; override only the
  methods a carrier does differently.
- Add `StatusMap` — declarative carrier-status-code → `CallbackType` mapping.
- Add `CallbackUrl` — a validated notify-URL value object (`CallbackUrl::for()`
  builds per-carrier URLs).
- Add the `Transport` contract — the HTTP seam, so the kit stays dependency-free.

## v0.1.0

- Initial release: the `CarrierGateway` interface, `CarrierManager` registry,
  normalized `CallbackEvent` / `CallbackType`, `Money` / result value objects,
  HMAC `Signature` verification, and a reference `FakeCarrier`.
