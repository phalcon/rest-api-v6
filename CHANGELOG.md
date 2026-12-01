# Changelog

All notable changes are documented here. The format is based on [Keep a Changelog][keep_a_changelog] and this project adheres to [Semantic Versioning][semantic_versioning].

## [1.0.0](https://github.com/phalcon/rest-api-v6/releases/tag/v1.0.0) (2026-11-30)

### Added

- The first release: a sample REST API application with Phalcon v6
- The CI runs the tests on PHP 8.6
- `composer.lock` is now in the repository

### Changed

- The requirement for `phalcon/phalcon` is now `^6.0` (the stable release)
- The code uses the Phalcon 6.0 API: `Phalcon\Domain\Payload\Payload` and `Status`, the DataMapper query constructors and `Phalcon\Logger\LoggerInterface`
- The GitHub Actions in the CI use pinned commit hashes


[keep_a_changelog]: https://keepachangelog.com/en/1.1.0/
[semantic_versioning]: https://semver.org/spec/v2.0.0.html
