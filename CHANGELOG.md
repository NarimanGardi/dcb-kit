# Changelog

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
