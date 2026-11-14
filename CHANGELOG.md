# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Security

- `GET /user/{id}` no longer returns `password`, `tokenPassword`, `tokenId` or
  `issuer`. `tokenPassword` is the per-user HMAC secret the JWT layer signs and
  verifies with, so the response previously carried everything needed to forge
  that user's tokens.
- `POST /user` and `PUT /user/{id}` no longer accept `issuer`, `tokenId` or
  `tokenPassword`. They are generated server-side when a user is created and
  cannot be changed through the API.
- `/fpm-status` is no longer reachable from outside the container. It disclosed
  script paths, request URIs, per-worker state and traffic volumes, and was
  excluded from the access log, so scraping it left no trace. `/fpm-ping` stays
  open. Operators read the status page from inside the container.
- `POST /auth/login` now has its own rate limit of 10 requests per minute with a
  burst of 5, separate from the general 10 r/s. The shared limit permitted about
  36,000 credential attempts per hour per address, and each attempt costs an
  Argon2 verification, which made it a denial-of-service surface as well.
- Passwords are hashed with Argon2id rather than Argon2i. Existing hashes keep
  working - `password_verify()` reads the algorithm from the hash - and
  `Security::needsRehash()` reports which stored hashes are candidates for
  upgrading.

### Added

- `TokenIdentity`, which generates the per-user token credentials. `tokenId` is
  32 random hex characters; `tokenPassword` is 256 bits of entropy in a form the
  JWT builder's passphrase rules accept.
- Optional setting `TOKEN_ISSUER`, defaulting to `https://rest-api.phalcon.io`.
- A test that fails when an action is reachable without a token. Guards attach
  by class-name prefix and nothing subtracts them, so an action under an
  unlisted namespace was silently unauthenticated. Adding one now forces a
  decision instead of defaulting to open.

### Changed

- The domain layer is now `Action → Handler → Repository`. The Service, Facade,
  CommandBus, HandlerLocator, CommandFactory and Command layers are gone -
  44 source files whose combined behavior was forwarding an unchanged value to
  the next hop. Handlers receive the sanitized input DTO directly, and each
  action names its handler by concrete type, so the container no longer pins a
  single action. No HTTP response changed.
- Value objects declare their serialized fields explicitly instead of deriving
  them from `get_object_vars()`. A property no longer reaches a response body
  merely by existing.

### Notes

Authorization is still absent: any caller holding a valid token may read and
write any user or company. `status` also remains client-writable. Both are known
and deliberately deferred - this release closes the disclosure and the
mass-assignment of token credentials, not the missing authorization layer.

## 1.0.0

Under development
