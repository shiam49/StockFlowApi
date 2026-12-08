<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Redis;

use Faker\Factory;
use Makamay\StockFlow\Application\RateLimit\RateLimiterInterface;
use Makamay\StockFlow\Infrastructure\Redis\RedisRateLimiter;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Predis\Client;
use Psr\Container\ContainerInterface;

/**
 * The rate limiter against the real Redis server (database REDIS_DATABASE,
 * which phpunit.xml.dist sets to 1 for tests). Each test uses its own key.
 */
final class RedisRateLimiterTest extends TestCase
{
    #[Test]
    public function it_allows_up_to_the_limit_then_refuses_until_the_window_ends(): void
    {
        $limiter = self::limiter();
        $key = self::key();

        self::assertTrue($limiter->hit($key, 2, 60)->allowed);
        self::assertTrue($limiter->hit($key, 2, 60)->allowed);
        $refused = $limiter->hit($key, 2, 60);

        self::assertFalse($refused->allowed);
        self::assertGreaterThan(0, $refused->retryAfterSeconds);
        self::assertLessThanOrEqual(60, $refused->retryAfterSeconds);
    }

    #[Test]
    public function it_stores_the_count_under_the_prefixed_key_with_the_window_as_expiry(): void
    {
        $key = self::key();

        self::limiter()->hit($key, 10, 60);
        self::limiter()->hit($key, 10, 60);

        $redis = self::clientWithoutPrefix();
        $storedKey = self::settings()['prefix'] . 'rate_limit:' . $key;
        self::assertSame('2', $redis->get($storedKey));
        $ttl = $redis->ttl($storedKey);
        self::assertGreaterThan(0, $ttl);
        self::assertLessThanOrEqual(60, $ttl);
    }

    #[Test]
    public function keys_are_counted_separately(): void
    {
        $limiter = self::limiter();
        $first = self::key();

        $limiter->hit($first, 1, 60);

        self::assertFalse($limiter->hit($first, 1, 60)->allowed);
        self::assertTrue($limiter->hit(self::key(), 1, 60)->allowed);
    }

    #[Test]
    public function a_counter_without_expiry_gets_one_instead_of_blocking_forever(): void
    {
        $key = self::key();
        $storedKey = self::settings()['prefix'] . 'rate_limit:' . $key;
        $redis = self::clientWithoutPrefix();
        // As if the EXPIRE after the first hit had been lost.
        $redis->set($storedKey, '5');

        $refused = self::limiter()->hit($key, 2, 30);

        self::assertFalse($refused->allowed);
        self::assertSame(30, $refused->retryAfterSeconds);
        self::assertGreaterThan(0, $redis->ttl($storedKey));
    }

    #[Test]
    public function it_allows_the_request_and_logs_a_warning_when_redis_cannot_be_reached(): void
    {
        // Nothing listens on port 1, so the connection is refused at once.
        $logs = new TestHandler();
        $limiter = new RedisRateLimiter(
            new Client(['host' => '127.0.0.1', 'port' => 1, 'timeout' => 0.5]),
            new Logger('test', [$logs]),
        );

        self::assertTrue($limiter->hit('login:203.0.113.7', 1, 60)->allowed);
        self::assertTrue($logs->hasWarningThatContains('Rate limiter is unavailable; request allowed.'));
    }

    private static function limiter(): RateLimiterInterface
    {
        $limiter = self::container()->get(RateLimiterInterface::class);
        self::assertInstanceOf(RedisRateLimiter::class, $limiter);

        return $limiter;
    }

    private static function container(): ContainerInterface
    {
        /** @var ContainerInterface $container */
        $container = require dirname(__DIR__, 3) . '/config/bootstrap.php';

        return $container;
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
