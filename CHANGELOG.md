# Changelog

All notable changes to this project will be documented in this file.

The format is based on Keep a Changelog and this project follows Semantic Versioning.

## [Unreleased]

## [1.0.0] - 2026-02-14

### Added
- Initial public release with stable package contract.
- Configurable queue stores: `cache`, `file`, and `database`.
- Database queue store with configurable connection, table, and logical key.
- Execution lock support for `seed:drain` (`--no-lock`, `--lock-store`, `--lock-seconds`).
- `seed:drain:doctor` diagnostics command.
- Event lifecycle for `seed:drain` and conditional seeder skip support.
- Package-local test suite using Pest + Testbench.
- Distribution optimization (`.gitattributes` + `archive.exclude`).

### Changed
- Queue behavior keeps duplicates by default and preserves insertion order.
- `--dedupe` is an explicit optional fallback.
- Successful seeder removal preserves failed/pending items correctly, including duplicate scenarios.
- Seeder queue registration (`SeedQueue`) and drain command (`seed:drain`).
