# Contributing

## Development Setup

1. Clone the package repository.
2. Install dependencies:

```bash
composer install
```

If Composer prompts for plugin trust, allow Pest plugin:

```text
pestphp/pest-plugin
```

or configure it in `composer.json` under:

```json
"config": {
  "allow-plugins": {
    "pestphp/pest-plugin": true
  }
}
```

## Running Tests

Run the package test suite:

```bash
composer test
```

## Coding Standards

Use Laravel Pint from the host project or your own workflow before opening a PR.

## Scope

- Keep behavior deterministic and explicit.
- Preserve queue execution order guarantees.
- Favor backward-compatible changes when possible.

## Release Process

Use `.github/RELEASE_TEMPLATE.md` as the canonical checklist for tagging and Packagist publication.
