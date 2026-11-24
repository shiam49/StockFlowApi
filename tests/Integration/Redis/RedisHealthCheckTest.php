<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Redis;

use Makamay\StockFlow\Infrastructure\Redis\RedisHealthCheck;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Predis\Client;
use Psr\Container\ContainerInterface;

final class RedisHealthCheckTest extends TestCase
{
    #[Test]
    public function it_is_healthy_when_redis_answers(): void
    {
        /** @var ContainerInterface $container */
        $container = require dirname(__DIR__, 3) . '/config/bootstrap.php';
        $check = $container->get(RedisHealthCheck::class);
        self::assertInstanceOf(RedisHealthCheck::class, $check);

        self::assertTrue($check->isHealthy());
    }

    #[Test]
    public function it_is_unhealthy_and_logs_a_warning_when_redis_cannot_be_reached(): void
    {
        // Nothing listens on port 1, so the connection is refused at once.
        $logs = new TestHandler();
        $check = new RedisHealthCheck(
            new Client(['host' => '127.0.0.1', 'port' => 1, 'timeout' => 0.5]),
            new Logger('test', [$logs]),
        );

        self::assertFalse($check->isHealthy());
        self::assertTrue($logs->hasWarningThatContains('Redis health check failed.'));
    }
}
