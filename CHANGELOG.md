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

### Added

- `TokenIdentity`, which generates the per-user token credentials. `tokenId` is
  32 random hex characters; `tokenPassword` is 256 bits of entropy in a form the
  JWT builder's passphrase rules accept.
- Optional setting `TOKEN_ISSUER`, defaulting to `https://rest-api.phalcon.io`.

### Changed

- Value objects declare their serialized fields explicitly instead of deriving
  them from `get_object_vars()`. A property no longer reaches a response body
  merely by existing.

### Notes

Authorization is still absent: any caller holding a valid token may read and
write any user or company. `status` also remains client-writable. Both are known
and deliberately deferred — this release closes the disclosure and the
mass-assignment of token credentials, not the missing authorization layer.

## 1.0.0

Under development
