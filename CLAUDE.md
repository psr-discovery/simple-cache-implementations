# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Overview

`psr-discovery/simple-cache-implementations` is the PSR-16 (Simple Cache) candidate registry of the [PSR Discovery](https://github.com/psr-discovery) suite: an ordered list of known `psr/simple-cache-implementation` packages, each with a version constraint and a closure that builds it. It holds no discovery logic. The engine (`PsrDiscovery\Discover`, `CandidatesCollection`, `CandidateEntity`, the abstract `Implementation`) lives in the separate `psr-discovery/discovery` repo, required here as `^1.5`, the release that added `Discover::simpleCache()`, and read from `vendor/psr-discovery/discovery`.

The other seven `*-implementations` repos share this layout, tooling and config file for file. `psr-discovery/all` is a metapackage that requires all eight.

## Commands

```bash
composer install
composer test            # pest, phpstan, psalm, rector (dry run), phpcs (dry run), in that order
composer pest            # tests only, random order
composer pest:coverage   # fails below 90% line coverage, writes coverage/clover.xml; needs pcov or xdebug
composer pest:mutate     # mutation testing, not part of composer test
vendor/bin/pest tests/Unit/Implementations/Psr16/SimpleCachesTest.php
vendor/bin/pest --filter "keeps the default candidates"
composer phpstan         # level max + strict rules
composer psalm           # errorLevel 1
composer rector          # dry run; composer rector:fix applies
composer phpcs           # src and tests, dry run; composer phpcs:fix applies
```

- Tests are in `tests/Unit/Implementations/Psr16/SimpleCachesTest.php`. The registry and `Discover` keep process-global static state and Pest runs in random order, so `beforeEach` resets both by reflection. Keep that when adding tests.
- The implementations the registry can build are dev dependencies, so the suite runs the real builders. For each package in the `installed implementations` dataset, a test builds the candidate, prefers it, and expects `Discover::simpleCache()` to return the same class. That fails for a wrong class name, a wrong constructor call, and a version range that excludes the installed release. Not covered this way: the candidates that need configuration, which are never built. `cache/apcu-adapter` is in the dataset only when the APCu extension is loaded, which it is not in CI or under `mise`; without it another test prefers the package and expects `Discover::simpleCache()` to pass over it.
- `composer.lock` is gitignored, so installs always resolve the newest versions the constraints allow.
- `mise.toml` pins PHP 8.2, the version CI lints and analyses on. Run `mise trust` once in this checkout.
- php-cs-fixer formats `src/` and `tests/`. Rector, PHPStan and Psalm only look at `src/`.
- `composer pest:coverage` fails below 90% line coverage and writes the Clover report CI reads, `coverage/clover.xml` (gitignored). The suite covers every line of `src/`; the minimum leaves a contribution some room and is not the target. `composer pest:mutate` runs Pest's mutation testing and is not part of `composer test` or CI.
- `phpunit.xml.dist` fails the run on a risky test and on a warning raised by this repo's own code. Pest 3 ignores PHPUnit's `failOnDeprecation`: a test that triggers a deprecation is counted as `deprecated` and the exit code stays 0. `vendor/bin/pest --display-deprecations` shows where each one comes from. On PHP 8.4 and newer, older releases of the implementations raise some.
- CI (`.github/workflows/ci.yml`) runs on pull requests and pushes to `1.x`: the tests on PHP 8.2, 8.3, 8.4, 8.5 and 8.6, each with the lowest and the highest versions the constraints allow; then on PHP 8.2 the coverage job, PHPStan, Psalm, Rector, php-cs-fixer, `composer validate --strict` and `composer-normalize --dry-run` (keep `composer.json` in normalized key order). That last command is the standalone `ergebnis/composer-normalize` tool, which `setup-php` installs in CI; it is not a dev dependency, so it is not in `vendor/bin`. A last job, `Required`, fails unless every other job succeeded. It is the only status check branch protection on `1.x` requires, so the job matrix can change without touching the protection rules. On pull requests one more job, `Integration`, calls the workflow of `psr-discovery/integration-tests` with the pull request's commit: it installs that commit into applications built on Laravel, Symfony, the Auth0 SDK and others, on each of those PHP versions, and checks what is discovered there. `Required` does not wait for it, so a failure there informs the review and does not block the merge.
- The `Coverage` job runs `composer pest:coverage` and passes the Clover report to `evansims/coverlint`, which writes the job summary and fails the job below 90%. Its weights count lines only, so its score is the line coverage Pest prints. The step also runs after a failed test run, as long as a report was written. The action is pinned to the commit of a release, which pins the binary it downloads too; Dependabot moves the pin. On a push to `1.x` the `Coverage badge` job commits the badge coverlint drew as `coverage.svg` to the orphan `coverlint` branch, and the README shows that file. `Required` does not wait for that job.
- The dev tools are the newest majors that run on PHP 8.2: Pest 3 (PHPUnit 11), PHPStan 2, Psalm 7, Rector 2 and php-cs-fixer 3. Pest 4 needs PHP 8.3. Checked on PHP 8.6: pest, phpstan, psalm and rector work, and php-cs-fixer stops because it knows PHP syntax only up to 8.5 (`PHP_CS_FIXER_IGNORE_ENV=1` overrides that).

## Architecture

Two files hold everything: `src/Implementations/Psr16/SimpleCaches.php` (`final class SimpleCaches extends Implementation implements SimpleCachesContract`) and its interface `src/Contracts/Implementations/Psr16/SimpleCachesContract.php`. Keep them in sync.

`PsrDiscovery\` maps to `src/` here and in every other suite package, so these classes share one namespace with the core's. Everything is static and process-global.

Registry API (shown for `SimpleCaches`):

- `candidates()` lazily builds the ordered `CandidatesCollection` of implementations that can be constructed with no configuration. Order is priority: the first installed match wins. Mock libraries come first on purpose. None is offered yet: `psr-mock/simple-cache-implementation` is not published (its repository holds a licence and a README), and a comment at the top of `candidates()` marks where its candidate goes when the package exists.
- `allCandidates()` is `candidates()` plus implementations that are recognised but need configuration to construct (their builder is `static fn (): null => null`). Here it adds 37 such entries (`laravel/framework`, `symfony/cache`, the `yiisoft/cache` and `cache/*-adapter` families and others), far more than the 3 buildable ones. `Discover` keeps the collection object it is first given, so `add()`, `prefer()` and `set()` rebuild that object in place through `refreshExtendedCandidates()`.
- `discover()`, `singleton()` and `discoveries()` delegate to `Discover::simpleCache()`, `Discover::simpleCache(singleton: true)` and `Discover::simpleCaches()` in the core, unless `use()` supplied an instance. The registry keeps no singleton of its own, so `SimpleCaches::singleton()` and `Discover::simpleCache(singleton: true)` return the same object.
- `add()`, `prefer()` and `set()` change the candidates collection and rebuild the `allCandidates()` list. They leave an instance set with `use()` in place.
- `use(?CacheInterface $instance)` pins an instance and `using()` returns it. `Discover::simpleCache()` asks `using()` before it looks at any candidate, so the pinned instance is returned there too, with or without `singleton: true`. `use(null)` returns to discovery.

What the core does with this class, and what follows from it:

- `Discover` names this class `Implementations\Psr16\SimpleCaches` below its own namespace and calls `using()`, `candidates()` and `allCandidates()` on it. Renaming the class, its namespace or those methods makes discovery throw `SupportPackageNotFoundException` until `discovery` is changed and released too.
- A candidate matches when `Composer\InstalledVersions::satisfies()` accepts its package name and constraint. The implementation class itself is never checked, and builders name it as a string default (`string $class = '\Vendor\Client'`) so nothing needs it installed. The analysers cannot see a wrong class name or constructor argument in a builder. The `installed implementations` tests can, but only for packages in `require-dev`; for anything else, check the upstream source at the lowest and the highest version of the range.
- `CandidatesCollection` is keyed by package name. Adding a second entry for the same package replaces the first, so two version ranges of one package cannot map to different classes.
- `Discover` remembers the matched candidate per interface until the candidate list changes. A `prefer()`, `add()` or `set()` made after a discovery takes effect on the next `Discover::simpleCache()` call and replaces its singleton.
- `Discover` also keeps the collection object it first received. A test that resets only the registry's private statics changes what `SimpleCaches::candidates()` returns but not what `Discover` iterates, and tests run in random order. That is why `beforeEach` here resets `Discover`'s statics too.

## What is built and what is only listed

Decided when the package was created. Do not relax either rule without asking.

- **No bridging.** The registry never wraps a PSR-6 pool to answer for PSR-16, and no builder may call `Discover::cache()`. An application that wants a PSR-6 pool behind PSR-16 wraps it itself and passes the result to `SimpleCaches::use()`.
- **A package is built only when it is one cache that needs no arguments.** That is the three `cache/*` adapters in `candidates()`. A library with several backends is listed and never built, even where one of its classes can be constructed with no arguments (`Sabre\Cache\Memory`, `Yiisoft\Cache\ArrayCache`, `chillerlan\SimpleCache\MemoryCache`, `Desarrolla2\Cache\Memory`, `Spiral\Cache\Storage\ArrayStorage`): choosing the in-memory backend of such a library is the application's decision.
- **Wrappers are listed.** `symfony/cache` (`Psr16Cache`, its only PSR-16 class from 5.0) and `cache/simple-cache-bridge` take a PSR-6 pool as a constructor argument. Listing them builds nothing.

What the ranges rest on. Each was checked by installing the release on PHP 8.2 and loading its classes:

- `symfony/cache` 3.3 to 4.4 ship `Simple\*` classes, 4.4 also has `Psr16Cache`, and from 5.0 that is the only one. Releases 4.0 do not install on PHP 8.2.
- `nette/caching` has `Nette\Bridges\Psr\PsrCacheAdapter` from 3.3.1. `matthiasmullie/scrapbook` has `Psr16\SimpleCache` in 1.4.8, the oldest release that installs on PHP 8.2, and none in 1.0. `cache/chain-adapter` implements PSR-16 from 2.0. A test holds those three bounds.
- `laminas/laminas-cache` 3 installs only next to one of its storage adapter packages. `SimpleCacheDecorator` wraps Laminas's own `StorageInterface`, not a PSR-6 pool.
- `voku/simple-cache` and the CakePHP engines can be constructed with no arguments and do not work that way: `CachePsr16::set()` returns `false` on the command line, and a CakePHP engine throws until `init()` has been called. That is why they are only listed.
- `tedivm/stash`, `beste/in-memory-cache` and `apix/cache`, which the PSR-6 registry knows, have no PSR-16 class.
- `topthink/framework` has a PSR-16 class from 6.0: `think\Cache`, a manager of the framework's cache stores that takes the application. Release 5.1 has a `think\Cache` that implements no interface. A test holds that bound. This one and the next were read in the upstream source and not installed.
- The key-value cache of RoadRunner is listed under two names. It is `spiral/roadrunner-kv` from 2.0, and from 4.5.0 the same repository also publishes `roadrunner/kv`, which replaces the old name. Composer reports a replaced package as installed, so an application on `roadrunner/kv` is listed under both, as a Tempest application is in the other registries. `Spiral\RoadRunner\KeyValue\Cache` needs an RPC connection and the name of a store.
- The dev install resolves the three buildable adapters to 2.0.0 with the lowest versions and to 3.0.0 with the highest, so this suite never builds their `^1.0` term. The `cache-ranges` scenario of `integration-tests` installs `^1.0` of `cache/array-adapter` and `cache/void-adapter`.

## Changing the candidate list

This is what nearly every change to this repo is.

1. Add or edit a `CandidateEntity::create(package:, version:, builder:)` call in `candidates()` (constructible with no configuration) or `refreshExtendedCandidates()` (needs configuration, builder returns null; these are what `allCandidates()` adds to `candidates()`). Position sets priority. Constraints are written `'^5.0 | ^6.0 | ^7.0'`.
2. Builders follow `static fn (string $class = '\Vendor\Class'): object => new $class()`, passing constructor dependencies as named arguments when needed. One differs: `cache/apcu-adapter` throws unless `extension_loaded('apcu')`, because the package only suggests the extension and its pool fails on the first `save()` without it. `Discover` treats a builder that throws as no match and moves on. The builder stays a single expression so that line coverage is 100% whether or not the extension is loaded.
3. Update the "Implementations" lists in `README.md` and add a `CHANGELOG.md` entry.
4. Update the expected package lists in the "priority order" and `allCandidates()` tests. If the package can be installed next to the others, also add it to `require-dev` with the same range (written with `||`, as `composer-normalize` wants) and to the `installed implementations` dataset.

A framework major that has reached end-of-life can be dropped from a range. Laravel is accepted from 12: the terms `^7.0` to `^11.0` were removed from `laravel/framework` and `illuminate/cache` together, once 11 stopped getting fixes. No `conflict` entry was added, so an application on one of those releases that updates this package no longer finds the two packages in `Discover::simpleCaches()`. The cells of a dropped major leave `integration-tests` before the range is narrowed here, because its CI runs against the released packages.

## Conventions

Enforced by php-cs-fixer (`src/` and `tests/`) and rector (`src/`), so run `composer phpcs:fix` instead of formatting by hand: `declare(strict_types=1)`, `final` classes, Yoda comparisons, `! $x` spacing, static closures, trailing commas in multiline lists, and class members sorted alphabetically within their visibility group (a new method goes in alphabetical position, not at the end). Static closures are not enforced in `tests/`, where Pest binds each test closure to the test case. Psalm reports a method that overrides or implements another without `#[Override]`.

Commit subjects follow the other registries: `feat:`, `fix:`, `chore:`, `docs:`, `change:` and `release: X.Y.Z`. `CHANGELOG.md` follows Keep a Changelog and credits the contributor and PR. Releases are tagged `X.Y.Z` on `1.x`.
