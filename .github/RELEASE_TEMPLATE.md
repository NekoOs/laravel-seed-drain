## Release Checklist

- [ ] Ensure CI is green on `main`.
- [ ] Run package tests locally:
  - [ ] `composer install`
  - [ ] `composer test`
- [ ] Update `CHANGELOG.md`:
  - [ ] Move relevant entries from `[Unreleased]` to the new version section.
  - [ ] Add release date.
- [ ] Create a semantic version tag:
  - [ ] `git tag vX.Y.Z`
  - [ ] `git push origin vX.Y.Z`
- [ ] Create GitHub Release for `vX.Y.Z`:
  - [ ] Title: `vX.Y.Z`
  - [ ] Notes sourced from `CHANGELOG.md`.
- [ ] Verify Packagist picked up the new tag:
  - [ ] Auto-sync via webhook, or
  - [ ] Manual update in Packagist package page.

## Notes

- Do not version `composer.lock` for this library package.
- Keep `composer.json` `version` key unset; use Git tags as source of truth.
- First stable public release for this package is `v1.0.0`.
