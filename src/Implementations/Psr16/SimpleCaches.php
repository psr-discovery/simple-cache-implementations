<?php

declare(strict_types=1);

namespace PsrDiscovery\Implementations\Psr16;

use Override;
use Psr\SimpleCache\CacheInterface;
use PsrDiscovery\Collections\CandidatesCollection;
use PsrDiscovery\Contracts\Implementations\Psr16\SimpleCachesContract;
use PsrDiscovery\Discover;
use PsrDiscovery\Entities\CandidateEntity;
use PsrDiscovery\Implementations\Implementation;
use RuntimeException;

use function extension_loaded;

final class SimpleCaches extends Implementation implements SimpleCachesContract
{
    private static ?CandidatesCollection $candidates = null;

    private static ?CandidatesCollection $extendedCandidates = null;

    private static ?CacheInterface $using = null;

    #[Override]
    public static function add(CandidateEntity $candidate): void
    {
        parent::add($candidate);
        self::refreshExtendedCandidates();
    }

    /**
     * @psalm-suppress MixedInferredReturnType,MixedReturnStatement
     */
    #[Override]
    public static function allCandidates(): CandidatesCollection
    {
        if (self::$extendedCandidates instanceof CandidatesCollection) {
            return self::$extendedCandidates;
        }

        $extendedCandidates = CandidatesCollection::create();
        self::$extendedCandidates = $extendedCandidates;
        self::refreshExtendedCandidates();

        return $extendedCandidates;
    }

    /**
     * @psalm-suppress MixedInferredReturnType,MixedReturnStatement
     */
    #[Override]
    public static function candidates(): CandidatesCollection
    {
        if (self::$candidates instanceof CandidatesCollection) {
            return self::$candidates;
        }

        self::$candidates = CandidatesCollection::create();

        // psr-mock/simple-cache-implementation is not published yet. Its candidate goes here, ahead of the others, when it is.

        self::$candidates->add(CandidateEntity::create(
            package: 'cache/array-adapter',
            version: '^1.0 | ^2.0 | ^3.0',
            builder: static fn (string $class = '\Cache\Adapter\PHPArray\ArrayCachePool'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'cache/apcu-adapter',
            version: '^1.0 | ^2.0 | ^3.0',
            builder: static fn (string $class = '\Cache\Adapter\Apcu\ApcuCachePool'): object => extension_loaded('apcu') ? new $class() : throw new RuntimeException('cache/apcu-adapter needs the APCu extension.'),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'cache/void-adapter',
            version: '^1.0 | ^2.0 | ^3.0',
            builder: static fn (string $class = '\Cache\Adapter\Void\VoidCachePool'): object => new $class(),
        ));

        return self::$candidates;
    }

    /**
     * @psalm-suppress MoreSpecificReturnType,LessSpecificReturnStatement
     */
    #[Override]
    public static function discover(): ?CacheInterface
    {
        if (self::$using instanceof CacheInterface) {
            return self::$using;
        }

        return Discover::simpleCache();
    }

    #[Override]
    public static function discoveries(): array
    {
        return Discover::simpleCaches();
    }

    #[Override]
    public static function prefer(string $package): void
    {
        parent::prefer($package);
        self::refreshExtendedCandidates();
    }

    #[Override]
    public static function set(CandidatesCollection $candidates): void
    {
        self::$candidates ??= CandidatesCollection::create();
        parent::set($candidates);
        self::refreshExtendedCandidates();
    }

    /**
     * @psalm-suppress MoreSpecificReturnType,LessSpecificReturnStatement
     */
    #[Override]
    public static function singleton(): ?CacheInterface
    {
        if (self::$using instanceof CacheInterface) {
            return self::$using;
        }

        return Discover::simpleCache(singleton: true);
    }

    #[Override]
    public static function use(?CacheInterface $instance): void
    {
        self::$using = $instance;
    }

    #[Override]
    public static function using(): ?CacheInterface
    {
        return self::$using;
    }

    private static function refreshExtendedCandidates(): void
    {
        $extendedCandidates = self::$extendedCandidates;

        if (! $extendedCandidates instanceof CandidatesCollection) {
            return;
        }

        $extendedCandidates->set(self::candidates());

        $extendedCandidates->add(CandidateEntity::create(
            package: 'laravel/framework',
            version: '^12.0 | ^13.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'illuminate/cache',
            version: '^12.0 | ^13.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'symfony/cache',
            version: '^3.3 | ^4.0 | ^5.0 | ^6.0 | ^7.0 | ^8.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'symfony/symfony',
            version: '^3.3 | ^4.0 | ^5.0 | ^6.0 | ^7.0 | ^8.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'cakephp/cakephp',
            version: '^4.0 | ^5.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'cakephp/cache',
            version: '^4.0 | ^5.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'laminas/laminas-cache',
            version: '^3.0 | ^4.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'neos/cache',
            version: '^7.0 | ^8.0 | ^9.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'nette/caching',
            version: '^3.3.1 | ^4.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'spiral/cache',
            version: '^3.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'hyperf/cache',
            version: '^2.0 | ^3.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'yiisoft/cache',
            version: '^1.0 | ^2.0 | ^3.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'yiisoft/cache-file',
            version: '^1.0 | ^2.0 | ^3.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'yiisoft/cache-redis',
            version: '^1.0 | ^2.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'yiisoft/cache-db',
            version: '^1.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'yiisoft/cache-apcu',
            version: '^1.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'yiisoft/cache-memcached',
            version: '^1.0 | ^2.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'cache/filesystem-adapter',
            version: '^1.0 | ^2.0 | ^3.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'cache/redis-adapter',
            version: '^1.0 | ^2.0 | ^3.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'cache/predis-adapter',
            version: '^1.0 | ^2.0 | ^3.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'cache/memcached-adapter',
            version: '^1.0 | ^2.0 | ^3.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'cache/memcache-adapter',
            version: '^1.0 | ^2.0 | ^3.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'cache/doctrine-adapter',
            version: '^1.0 | ^2.0 | ^3.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'cache/mongodb-adapter',
            version: '^1.0 | ^2.0 | ^3.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'cache/illuminate-adapter',
            version: '^0.4 | ^1.0 | ^2.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'cache/chain-adapter',
            version: '^2.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'phpfastcache/phpfastcache',
            version: '^9.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'matthiasmullie/scrapbook',
            version: '^1.4',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'voku/simple-cache',
            version: '^4.0 | ^5.0 | ^6.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'sabre/cache',
            version: '^1.0 | ^2.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'chillerlan/php-cache',
            version: '^4.0 | ^5.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'desarrolla2/cache',
            version: '^3.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'kodus/file-cache',
            version: '^1.0 | ^2.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'cache/simple-cache-bridge',
            version: '^1.0 | ^2.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'topthink/framework',
            version: '^6.0 | ^8.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'spiral/roadrunner-kv',
            version: '^2.0 | ^3.0 | ^4.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'roadrunner/kv',
            version: '^4.5',
            builder: static fn (): null => null,
        ));
    }
}
