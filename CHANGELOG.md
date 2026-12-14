# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.0] - 2026-12-13

### Added

-   `Discover::simpleCaches()` lists [`topthink/framework`](https://github.com/top-think/framework) `^6.0 | ^8.0`, the cache of ThinkPHP, and the key-value cache of RoadRunner under both of its names: [`spiral/roadrunner-kv`](https://github.com/roadrunner-php/kv) `^2.0 | ^3.0 | ^4.0` and `roadrunner/kv` `^4.5`, the name it has from 4.5.0, which replaces the first. Each needs configuration, so none is instantiated.

### Removed

-   `laravel/framework` and `illuminate/cache` are listed from 12 only (`^12.0 | ^13.0`). Laravel 7 to 11 are end-of-life, and `Discover::simpleCaches()` no longer lists the two packages on those releases.

## [1.0.0] - 2026-12-13

### Added

-   First release. `Discover::simpleCache()` and `Discover::simpleCaches()` discover [PSR-16 Simple Cache](https://www.php-fig.org/psr/psr-16/) implementations. They need `psr-discovery/discovery` 1.5 or later.
-   `cache/array-adapter`, `cache/apcu-adapter` (when the APCu extension is loaded) and `cache/void-adapter` are instantiated automatically. `Discover::simpleCaches()` lists 34 more packages that the application has to instantiate itself, among them `laravel/framework`, `symfony/cache`, `cakephp/cakephp`, `laminas/laminas-cache` and the `yiisoft/cache` family. A PSR-6 cache is never wrapped to stand in for a PSR-16 one.
