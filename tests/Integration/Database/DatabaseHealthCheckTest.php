<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Database;

use Doctrine\DBAL\DriverManager;
use Makamay\StockFlow\Infrastructure\Doctrine\DatabaseHealthCheck;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;

final class DatabaseHealthCheckTest extends TestCase
{
    #[Test]
    public function it_is_healthy_when_the_database_answers(): void
    {
        /** @var ContainerInterface $container */
        $container = require dirname(__DIR__, 3) . '/config/bootstrap.php';

        $check = $container->get(DatabaseHealthCheck::class);
        self::assertInstanceOf(DatabaseHealthCheck::class, $check);

        self::assertTrue($check->isHealthy());
    }

    #[Test]
    public function it_is_unhealthy_and_logs_an_error_when_the_database_cannot_be_reached(): void
    {
        // Nothing listens on port 1, so the connection is refused at once.
        $connection = DriverManager::getConnection([
            'driver' => 'pdo_mysql',
            'host' => '127.0.0.1',
            'port' => 1,
            'user' => 'nobody',
            'password' => 'wrong',
        ]);
        $logs = new TestHandler();

        $check = new DatabaseHealthCheck($connection, new Logger('test', [$logs]));

        self::assertFalse($check->isHealthy());
        self::assertTrue($logs->hasErrorThatContains('Database health check failed.'));
    }
}
