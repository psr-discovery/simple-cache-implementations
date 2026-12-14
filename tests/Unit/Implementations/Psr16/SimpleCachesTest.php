<?php

declare(strict_types=1);

use Cache\Adapter\PHPArray\ArrayCachePool;
use Composer\Semver\Constraint\ConstraintInterface;
use Composer\Semver\{Semver, VersionParser};
use Psr\SimpleCache\CacheInterface;
use PsrDiscovery\Collections\CandidatesCollection;
use PsrDiscovery\Discover;
use PsrDiscovery\Entities\CandidateEntity;
use PsrDiscovery\Implementations\Psr16\SimpleCaches;

beforeEach(function (): void {
    foreach ([SimpleCaches::class] as $registry) {
        $reflection = new ReflectionClass($registry);

        foreach (['candidates', 'extendedCandidates', 'using'] as $property) {
            $reflection->getProperty($property)->setValue(null, null);
        }
    }

    $discover = new ReflectionClass(Discover::class);

    foreach (['candidates', 'discovered', 'extendedCandidates', 'singletons', 'snapshots'] as $property) {
        $discover->getProperty($property)->setValue(null, []);
    }
});

it('keeps the default candidates when prefer() is the first call', function (): void {
    SimpleCaches::prefer('cache/void-adapter');

    $packages = array_keys(SimpleCaches::candidates()->all());

    expect($packages[0] ?? null)->toBe('cache/void-adapter');
    expect($packages)->toContain('cache/array-adapter');
});

it('reports the instance passed to use() through using()', function (): void {
    $instance = mock(CacheInterface::class);
    SimpleCaches::use($instance);

    expect(SimpleCaches::using())->toBe($instance);
});

it('makes Discover::simpleCache() return the instance passed to use()', function (): void {
    $instance = mock(CacheInterface::class);
    SimpleCaches::use($instance);

    expect(Discover::simpleCache())->toBe($instance);
});

it('keeps cache/array-adapter buildable in allCandidates()', function (): void {
    expect(SimpleCaches::allCandidates()->get('cache/array-adapter'))->toBe(SimpleCaches::candidates()->get('cache/array-adapter'));
});

it('leaves out the releases of a package that have no PSR-16 class', function (string $package, string $without, string $with): void {
    $version = SimpleCaches::allCandidates()->get($package)?->getVersion() ?? '';

    expect(Semver::satisfies($with, $version))->toBeTrue()
        ->and(Semver::satisfies($without, $version))->toBeFalse();
})->with([
    'cache/chain-adapter' => ['cache/chain-adapter', '1.1.0', '2.0.0'],
    'matthiasmullie/scrapbook' => ['matthiasmullie/scrapbook', '1.0.0', '1.4.8'],
    'nette/caching' => ['nette/caching', '3.3.0', '3.3.1'],
    'topthink/framework' => ['topthink/framework', '5.1.42', '6.0.0'],
]);

it('adds to the list allCandidates() already returned', function (): void {
    $all = SimpleCaches::allCandidates();

    SimpleCaches::add(CandidateEntity::create('vendor/custom', '^1.0', static fn (): object => new stdClass()));

    expect($all->has('vendor/custom'))->toBeTrue();
});

it('replaces the list allCandidates() already returned when set() is called', function (): void {
    $all = SimpleCaches::allCandidates();

    SimpleCaches::set(CandidatesCollection::create([
        'vendor/custom' => CandidateEntity::create('vendor/custom', '^1.0', static fn (): object => new stdClass()),
    ]));

    expect($all->has('vendor/custom'))->toBeTrue();
    expect($all->has('cache/array-adapter'))->toBeFalse();
});

it('reorders the list allCandidates() already returned when prefer() is called', function (): void {
    $all = SimpleCaches::allCandidates();

    SimpleCaches::prefer('cache/void-adapter');

    expect(array_key_first($all->all()))->toBe('cache/void-adapter');
});

it('keeps the candidates that need configuration when set() is called', function (): void {
    $all = SimpleCaches::allCandidates();

    SimpleCaches::set(CandidatesCollection::create());

    expect($all->has('symfony/cache'))->toBeTrue();
});

it('shares its singleton with Discover', function (): void {
    SimpleCaches::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => mock(CacheInterface::class)),
    ]));

    expect(SimpleCaches::singleton())->toBe(Discover::simpleCache(singleton: true));
});

it('keeps the instance passed to use() when its candidates change', function (): void {
    $instance = mock(CacheInterface::class);
    SimpleCaches::use($instance);

    SimpleCaches::add(CandidateEntity::create('vendor/custom', '^1.0', static fn (): object => new stdClass()));
    SimpleCaches::prefer('vendor/custom');
    SimpleCaches::set(CandidatesCollection::create());

    expect(SimpleCaches::using())->toBe($instance);
});

dataset('installed implementations', [
    'cache/array-adapter',
    ...(\extension_loaded('apcu') ? ['cache/apcu-adapter'] : []),
    'cache/void-adapter',
]);

it('passes over cache/apcu-adapter when the APCu extension is not loaded', function (): void {
    SimpleCaches::prefer('cache/apcu-adapter');

    expect(Discover::simpleCache())->toBeInstanceOf(ArrayCachePool::class);
})->skip(\extension_loaded('apcu'), 'The APCu extension is loaded.');

it('lists cache/apcu-adapter whether or not the APCu extension is loaded', function (): void {
    $packages = array_map(static fn (CandidateEntity $candidate): string => $candidate->getPackage(), Discover::simpleCaches());

    expect($packages)->toContain('cache/apcu-adapter');
});

it('lists its candidates in priority order', function (): void {
    expect(array_keys(SimpleCaches::candidates()->all()))->toBe([
        'cache/array-adapter',
        'cache/apcu-adapter',
        'cache/void-adapter',
    ]);
});

it('appends the candidates that need configuration in allCandidates()', function (): void {
    expect(array_keys(SimpleCaches::allCandidates()->all()))->toBe([
        ...array_keys(SimpleCaches::candidates()->all()),
        'laravel/framework',
        'illuminate/cache',
        'symfony/cache',
        'symfony/symfony',
        'cakephp/cakephp',
        'cakephp/cache',
        'laminas/laminas-cache',
        'neos/cache',
        'nette/caching',
        'spiral/cache',
        'hyperf/cache',
        'yiisoft/cache',
        'yiisoft/cache-file',
        'yiisoft/cache-redis',
        'yiisoft/cache-db',
        'yiisoft/cache-apcu',
        'yiisoft/cache-memcached',
        'cache/filesystem-adapter',
        'cache/redis-adapter',
        'cache/predis-adapter',
        'cache/memcached-adapter',
        'cache/memcache-adapter',
        'cache/doctrine-adapter',
        'cache/mongodb-adapter',
        'cache/illuminate-adapter',
        'cache/chain-adapter',
        'phpfastcache/phpfastcache',
        'matthiasmullie/scrapbook',
        'voku/simple-cache',
        'sabre/cache',
        'chillerlan/php-cache',
        'desarrolla2/cache',
        'kodus/file-cache',
        'cache/simple-cache-bridge',
        'topthink/framework',
        'spiral/roadrunner-kv',
        'roadrunner/kv',
    ]);
});

it('lists Laravel from 12 and none of the releases before it', function (string $package): void {
    $version = SimpleCaches::allCandidates()->get($package)?->getVersion() ?? '';

    expect(Semver::satisfies('12.0.0', $version))->toBeTrue()
        ->and(Semver::satisfies('13.0.0', $version))->toBeTrue()
        ->and(Semver::satisfies('11.47.0', $version))->toBeFalse()
        ->and(Semver::satisfies('7.30.6', $version))->toBeFalse();
})->with(['laravel/framework', 'illuminate/cache']);

it('gives every candidate a version constraint Composer can parse', function (): void {
    $parser = new VersionParser();

    foreach (SimpleCaches::allCandidates()->all() as $candidate) {
        expect($parser->parseConstraints($candidate->getVersion()))->toBeInstanceOf(ConstraintInterface::class);
    }
});

it('discovers and builds each implementation installed for development', function (string $package): void {
    $candidate = SimpleCaches::candidates()->get($package);

    expect($candidate)->toBeInstanceOf(CandidateEntity::class);

    $built = $candidate->build();
    SimpleCaches::prefer($package);

    expect($built)->toBeInstanceOf(CacheInterface::class)
        ->and(Discover::simpleCache())->toBeInstanceOf($built::class);
})->with('installed implementations');

it('returns the same candidates collection on every call', function (): void {
    expect(SimpleCaches::candidates())->toBe(SimpleCaches::candidates())
        ->and(SimpleCaches::allCandidates())->toBe(SimpleCaches::allCandidates());
});

it('discovers a candidate passed to add() once it is preferred', function (): void {
    $instance = mock(CacheInterface::class);
    SimpleCaches::add(CandidateEntity::create('pestphp/pest', '*', static fn (): object => $instance));
    SimpleCaches::prefer('pestphp/pest');

    expect(SimpleCaches::discover())->toBe($instance);
});

it('discovers only from the candidates passed to set()', function (): void {
    $instance = mock(CacheInterface::class);
    SimpleCaches::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => $instance),
    ]));

    expect(SimpleCaches::discover())->toBe($instance);
});

it('discovers nothing when no candidate is installed', function (): void {
    SimpleCaches::set(CandidatesCollection::create([
        CandidateEntity::create('vendor/missing', '^1.0', static fn (): object => new stdClass()),
    ]));

    expect(SimpleCaches::discover())->toBeNull()
        ->and(SimpleCaches::singleton())->toBeNull();
});

it('builds a new instance on every discover() call', function (): void {
    SimpleCaches::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => mock(CacheInterface::class)),
    ]));

    expect(SimpleCaches::discover())->toBeInstanceOf(CacheInterface::class)->not->toBe(SimpleCaches::discover());
});

it('returns one instance from singleton()', function (): void {
    SimpleCaches::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => mock(CacheInterface::class)),
    ]));

    expect(SimpleCaches::singleton())->toBeInstanceOf(CacheInterface::class)->toBe(SimpleCaches::singleton());
});

it('returns the instance passed to use() from discover() and singleton()', function (): void {
    $instance = mock(CacheInterface::class);
    SimpleCaches::use($instance);

    expect(SimpleCaches::discover())->toBe($instance)
        ->and(SimpleCaches::singleton())->toBe($instance);
});

it('returns to discovery when use() is given null', function (): void {
    $discovered = mock(CacheInterface::class);
    SimpleCaches::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => $discovered),
    ]));
    SimpleCaches::use(mock(CacheInterface::class));
    SimpleCaches::use(null);

    expect(SimpleCaches::using())->toBeNull()
        ->and(SimpleCaches::discover())->toBe($discovered);
});

it('lists the installed candidates through discoveries()', function (): void {
    SimpleCaches::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => new stdClass()),
        CandidateEntity::create('vendor/missing', '^1.0', static fn (): object => new stdClass()),
    ]));

    $packages = array_map(static fn (CandidateEntity $candidate): string => $candidate->getPackage(), SimpleCaches::discoveries());

    expect($packages)->toContain('pestphp/pest')->not->toContain('vendor/missing');
});
