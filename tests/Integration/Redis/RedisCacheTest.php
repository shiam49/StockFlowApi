<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Redis;

use Faker\Factory;
use Makamay\StockFlow\Application\Cache\CacheInterface;
use Makamay\StockFlow\Infrastructure\Redis\RedisCache;
use Makamay\StockFlow\Tests\Unit\Application\Cache\CacheContractTestCase;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Predis\Client;
use Predis\ClientInterface;
use Psr\Container\ContainerInterface;

/**
 * Runs the cache contract against the real Redis server (database
 * REDIS_DATABASE, which phpunit.xml.dist sets to 1 for tests), plus the
 * Redis-specific behaviour: key prefix, JSON, expiry, failures.
 */
final class RedisCacheTest extends CacheContractTestCase
{
    protected function createCache(): CacheInterface
    {
        $cache = self::container()->get(CacheInterface::class);
        self::assertInstanceOf(RedisCache::class, $cache);

        return $cache;
    }

    #[Test]
    public function it_stores_json_under_the_prefixed_key_with_the_ttl(): void
    {
        $cache = $this->createCache();
        $key = self::key();

        $cache->set($key, ['name' => 'T-shirt', 'active' => true], 60);

        $redis = self::clientWithoutPrefix();
        $storedKey = self::settings()['prefix'] . $key;
        self::assertSame('{"name":"T-shirt","active":true}', $redis->get($storedKey));
        $ttl = $redis->ttl($storedKey);
        self::assertGreaterThan(0, $ttl);
        self::assertLessThanOrEqual(60, $ttl);
    }

    #[Test]
    #[DataProvider('storedValuesThatAreNotJsonArrays')]
    public function a_stored_value_that_is_not_a_json_array_is_a_miss(string $storedValue): void
    {
        $logs = new TestHandler();
        $cache = new RedisCache(self::client(), new Logger('test', [$logs]));
        $key = self::key();
        self::clientWithoutPrefix()->set(self::settings()['prefix'] . $key, $storedValue, 'EX', 60);

        self::assertNull($cache->get($key));
        self::assertTrue($logs->hasWarningThatContains('Redis cache entry is not a JSON array'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function storedValuesThatAreNotJsonArrays(): iterable
    {
        yield 'not JSON' => ['not json'];
        yield 'JSON string' => ['"T-shirt"'];
        yield 'JSON number' => ['42'];
        yield 'JSON null' => ['null'];
    }

    #[Test]
    public function it_acts_as_a_miss_and_logs_warnings_when_redis_cannot_be_reached(): void
    {
        // Nothing listens on port 1, so the connection is refused at once.
        $logs = new TestHandler();
        $cache = new RedisCache(
            new Client(['host' => '127.0.0.1', 'port' => 1, 'timeout' => 0.5]),
            new Logger('test', [$logs]),
        );

        $cache->set('product:1', ['name' => 'T-shirt'], 60);
        $cache->delete('product:1');

        self::assertNull($cache->get('product:1'));
        self::assertTrue($logs->hasWarningThatContains('Redis cache set failed.'));
        self::assertTrue($logs->hasWarningThatContains('Redis cache delete failed.'));
        self::assertTrue($logs->hasWarningThatContains('Redis cache get failed.'));
    }

    private static function container(): ContainerInterface
    {
        /** @var ContainerInterface $container */
        $container = require dirname(__DIR__, 3) . '/config/bootstrap.php';

        return $container;
    }

    /**
     * The application's Redis client (with the key prefix).
     */
    private static function client(): ClientInterface
    {
        $client = self::container()->get(ClientInterface::class);
        self::assertInstanceOf(ClientInterface::class, $client);

        return $client;
    }

    /**
     * A client for the same Redis database without the key prefix, to see
     * the keys exactly as they are stored.
     */
    private static function clientWithoutPrefix(): Client
    {
        $settings = self::settings();

        return new Client([
            'host' => $settings['host'],
            'port' => $settings['port'],
            'database' => $settings['database'],
        ]);
    }

    /**
     * @return array{host: string, port: int, database: int, prefix: string}
     */
    private static function settings(): array
    {
        /** @var array{redis: array{host: string, port: int, database: int, prefix: string}} $settings */
        $settings = self::container()->get('settings');

        return $settings['redis'];
    }

    private static function key(): string
    {
        return 'test:' . Factory::create()->uuid();
    }
}
