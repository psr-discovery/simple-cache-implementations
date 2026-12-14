**Lightweight library that discovers available [PSR-16 Simple Cache](https://www.php-fig.org/psr/psr-16/) implementations by searching for a list of well-known packages that implement the relevant interface, and returns an instance of the first one that is found.**

![coverage](https://raw.githubusercontent.com/psr-discovery/simple-cache-implementations/coverlint/coverage.svg)

This package is part of the [PSR Discovery](https://github.com/psr-discovery) utility suite, which also supports [PSR-20 Clocks](https://github.com/psr-discovery/clock-implementations), [PSR-18 HTTP Clients](https://github.com/psr-discovery/http-client-implementations), [PSR-17 HTTP Factories](https://github.com/psr-discovery/http-factory-implementations), [PSR-14 Event Dispatchers](https://github.com/psr-discovery/event-dispatcher-implementations), [PSR-11 Containers](https://github.com/psr-discovery/container-implementations), [PSR-6 Caches](https://github.com/psr-discovery/cache-implementations) and [PSR-3 Logs](https://github.com/psr-discovery/log-implementations).

This is largely intended for inclusion in libraries like SDKs that wish to support PSR-16 Simple Caches without requiring hard dependencies on specific implementations or demanding extra configuration by users.

-   [Requirements](#requirements)
-   [Implementations](#implementations)
-   [Installation](#installation)
-   [Usage](#usage)
-   [Handling Failures](#handling-failures)
-   [Singletons](#singletons)
-   [Mocking Priority](#mocking-priority)
-   [Preferring an Implementation](#preferring-an-implementation)
-   [Using a Specific Implementation](#using-a-specific-implementation)

## Requirements

-   PHP 8.2+
-   Composer 2.0+

Successful discovery requires the presence of a compatible implementation in the host application. This library does not install any implementations for you.

## Implementations

The following `psr/simple-cache-implementation` implementations are discovered and instantiated automatically:

-   [cache/apcu-adapter](https://github.com/php-cache/apcu-adapter) ^1.0 | ^2.0 | ^3.0
-   [cache/array-adapter](https://github.com/php-cache/array-adapter) ^1.0 | ^2.0 | ^3.0
-   [cache/void-adapter](https://github.com/php-cache/void-adapter) ^1.0 | ^2.0 | ^3.0

The following implementations can be discovered, but require manual instantiation due to their configuration requirements:

-   [cache/chain-adapter](https://github.com/php-cache/chain-adapter) ^2.0
-   [cache/doctrine-adapter](https://github.com/php-cache/doctrine-adapter) ^1.0 | ^2.0 | ^3.0
-   [cache/filesystem-adapter](https://github.com/php-cache/filesystem-adapter) ^1.0 | ^2.0 | ^3.0
-   [cache/illuminate-adapter](https://github.com/php-cache/illuminate-adapter) ^0.4 | ^1.0 | ^2.0
-   [cache/memcache-adapter](https://github.com/php-cache/memcache-adapter) ^1.0 | ^2.0 | ^3.0
-   [cache/memcached-adapter](https://github.com/php-cache/memcached-adapter) ^1.0 | ^2.0 | ^3.0
-   [cache/mongodb-adapter](https://github.com/php-cache/mongodb-adapter) ^1.0 | ^2.0 | ^3.0
-   [cache/predis-adapter](https://github.com/php-cache/predis-adapter) ^1.0 | ^2.0 | ^3.0
-   [cache/redis-adapter](https://github.com/php-cache/redis-adapter) ^1.0 | ^2.0 | ^3.0
-   [cache/simple-cache-bridge](https://github.com/php-cache/simple-cache-bridge) ^1.0 | ^2.0
-   [cakephp/cache](https://github.com/cakephp/cache) ^4.0 | ^5.0
-   [cakephp/cakephp](https://github.com/cakephp/cakephp) ^4.0 | ^5.0
-   [chillerlan/php-cache](https://github.com/chillerlan/php-cache) ^4.0 | ^5.0
-   [desarrolla2/cache](https://github.com/desarrolla2/Cache) ^3.0
-   [hyperf/cache](https://github.com/hyperf/cache) ^2.0 | ^3.0
-   [illuminate/cache](https://github.com/illuminate/cache) ^12.0 | ^13.0
-   [kodus/file-cache](https://github.com/kodus/file-cache) ^1.0 | ^2.0
-   [laminas/laminas-cache](https://github.com/laminas/laminas-cache) ^3.0 | ^4.0
-   [laravel/framework](https://github.com/laravel/framework) ^12.0 | ^13.0
-   [matthiasmullie/scrapbook](https://github.com/matthiasmullie/scrapbook) ^1.4
-   [neos/cache](https://github.com/neos/cache) ^7.0 | ^8.0 | ^9.0
-   [nette/caching](https://github.com/nette/caching) ^3.3.1 | ^4.0
-   [phpfastcache/phpfastcache](https://github.com/TruCopilot/phpfastcache) ^9.0
-   [roadrunner/kv](https://github.com/roadrunner-php/kv) ^4.5
-   [sabre/cache](https://github.com/sabre-io/cache) ^1.0 | ^2.0
-   [spiral/cache](https://github.com/spiral/cache) ^3.0
-   [spiral/roadrunner-kv](https://github.com/roadrunner-php/kv) ^2.0 | ^3.0 | ^4.0
-   [symfony/cache](https://github.com/symfony/cache) ^3.3 | ^4.0 | ^5.0 | ^6.0 | ^7.0 | ^8.0
-   [symfony/symfony](https://github.com/symfony/symfony) ^3.3 | ^4.0 | ^5.0 | ^6.0 | ^7.0 | ^8.0
-   [topthink/framework](https://github.com/top-think/framework) ^6.0 | ^8.0
-   [voku/simple-cache](https://github.com/voku/simple-cache) ^4.0 | ^5.0 | ^6.0
-   [yiisoft/cache](https://github.com/yiisoft/cache) ^1.0 | ^2.0 | ^3.0
-   [yiisoft/cache-apcu](https://github.com/yiisoft/cache-apcu) ^1.0
-   [yiisoft/cache-db](https://github.com/yiisoft/cache-db) ^1.0
-   [yiisoft/cache-file](https://github.com/yiisoft/cache-file) ^1.0 | ^2.0 | ^3.0
-   [yiisoft/cache-memcached](https://github.com/yiisoft/cache-memcached) ^1.0 | ^2.0
-   [yiisoft/cache-redis](https://github.com/yiisoft/cache-redis) ^1.0 | ^2.0

If [a particular implementation](https://packagist.org/providers/psr/simple-cache-implementation) is missing that you'd like to see, please open a pull request adding support.

## Installation

```bash
composer require psr-discovery/simple-cache-implementations
```

## Usage

```php
use PsrDiscovery\Discover;

// Return an instance of the first discovered PSR-16 Simple Cache implementation, or null.
$cache = Discover::simpleCache();

if ($cache !== null) {
    $cache->set('foo', 'bar');
    $value = $cache->get('foo');
}
```

Most cache libraries need configuration, such as a directory or a connection, and are not instantiated for you. When only such libraries are installed, as in a Laravel or Symfony application, `Discover::simpleCache()` returns `null`. See [Handling Failures](#handling-failures).

Only a library's own PSR-16 classes are discovered. `Discover::simpleCache()` never wraps a PSR-6 cache to stand in for a PSR-16 one, and never picks one backend out of a library that ships several. An application that wants either builds the cache itself and passes it to [`use()`](#using-a-specific-implementation).

You can also use `Discover::simpleCaches()` to retrieve an array with all discovered implementations. This is useful if you want to support implementations that can't be instantiated without configuration.

```php
use PsrDiscovery\Discover;

$caches = Discover::simpleCaches();

foreach ($caches as $cache) {
    echo sprintf('Discovered %s (supports %s)', $cache->getPackage(), $cache->getVersion());
}
```

## Handling Failures

If the library is unable to discover a suitable PSR-16 implementation, the `Discover::simpleCache()` discovery method will simply return `null`. This allows you to handle the failure gracefully, for example by falling back to a default implementation.

Example:

```php
use PsrDiscovery\Discover;

$cache = Discover::simpleCache();

if ($cache === null) {
    // No suitable Simple Cache implementation was discovered.
    // Fall back to a default implementation.
    $cache = new DefaultCache();
}
```

## Singletons

By default, the `Discover::simpleCache()` method will always return a new instance of the discovered implementation. If you wish to use a singleton instance instead, simply pass `true` to the `$singleton` parameter of the discovery method.

Example:

```php
use PsrDiscovery\Discover;

// $cache1 !== $cache2 (default)
$cache1 = Discover::simpleCache();
$cache2 = Discover::simpleCache();

// $cache1 === $cache2
$cache1 = Discover::simpleCache(singleton: true);
$cache2 = Discover::simpleCache(singleton: true);
```

## Mocking Priority

This library will give priority to searching for a known, available mocking library before searching for a real implementation. This is to allow for easier testing of code that uses this library.

The expectation is that these mocking libraries will always be installed as development dependencies, and therefore if they are available, they are intended to be used.

No PSR-16 mocking library is supported yet. Support for one from [psr-mock](https://github.com/psr-mock) is planned.

## Preferring an Implementation

If you wish to prefer a specific implementation over others, you can `prefer()` it by package name:

```php
use PsrDiscovery\Discover;
use PsrDiscovery\Implementations\Psr16\SimpleCaches;

// Prefer a specific implementation of PSR-16 over others.
SimpleCaches::prefer('cache/array-adapter');

// Return an instance of Cache\Adapter\PHPArray\ArrayCachePool,
// or the next available from the list of candidates,
// Returns null if none are discovered.
$cache = Discover::simpleCache();
```

This will cause the `simpleCache()` method to return the preferred implementation if it is available, otherwise, it will fall back to the default behavior.

Note that assigning a preferred implementation will give it priority over the default preference of mocking libraries.

## Using a Specific Implementation

If you wish to skip discovery and supply the implementation yourself, pass an instance to `use()`:

```php
use PsrDiscovery\Discover;
use PsrDiscovery\Implementations\Psr16\SimpleCaches;

// Use this instance instead of discovering one.
SimpleCaches::use(new \Symfony\Component\Cache\Psr16Cache(new \Symfony\Component\Cache\Adapter\ArrayAdapter()));

// Returns the instance passed to use().
$cache = Discover::simpleCache();

// Pass null to return to normal discovery.
SimpleCaches::use(null);
```

The `simpleCache()` method returns that same instance on every call, with or without `singleton: true`, until you pass `null` to `use()`. `SimpleCaches::using()` returns the instance currently in use, or `null`.

---

This library is not produced or endorsed by, or otherwise affiliated with, the PHP-FIG.
