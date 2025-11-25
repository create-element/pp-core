# Changelog

All notable changes to Power Plugins Core will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Modern PSR-4 autoloading structure
- Extracted core classes from monolithic pp-core.php:
  - `Component` - Base component class for plugin initialization
  - `Settings\SettingsCore` - Settings management with type-safe getters/setters
  - `Post\Post` - Abstract post object wrapper
  - `Post\PostController` - Custom post type management with caching
  - `Term\Term` - Abstract term object wrapper
  - `Term\TermController` - Custom taxonomy management with caching
  - `MetaBox\MetaBox` - Meta box creation with nonce verification
- Composer package configuration
- PHPUnit, PHPStan, and PHPCS dev dependencies
- MIT License

### Changed
- Minimum PHP version: 8.1
- Namespace structure: `PowerPlugins\Core\*`
- Repository structure for modern development workflow

### Migration Notes
- This is a complete rewrite from pp-core.php v1.14.5
- Version 1.900.0 indicates pre-2.0 development status
- API is not yet stable - breaking changes expected before 2.0.0 release

## [1.900.0] - 2025-11-25

Initial development release. **Not production ready.**

### Notes
- Migrating from monolithic pp-core.php (v1.14.5, 2025-09-24)
- Core classes extracted and namespaced
- Utility functions migration in progress
- Tests being written
- Documentation being generated

[Unreleased]: https://github.com/create-element/pp-core/compare/v1.900.0...HEAD
[1.900.0]: https://github.com/create-element/pp-core/releases/tag/v1.900.0
