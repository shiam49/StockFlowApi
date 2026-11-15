<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration;

use Monolog\Level;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * Checks that config/bootstrap.php builds a working container.
 * The environment values come from phpunit.xml.dist.
 */
final class ContainerTest extends TestCase
{
    #[Test]
    public function bootstrap_returns_a_psr_container(): void
    {
        $container = require dirname(__DIR__, 2) . '/config/bootstrap.php';

        self::assertInstanceOf(ContainerInterface::class, $container);
    }

    #[Test]
    public function settings_are_read_from_the_environment_with_the_right_types(): void
    {
        $container = require dirname(__DIR__, 2) . '/config/bootstrap.php';
        self::assertInstanceOf(ContainerInterface::class, $container);

        self::assertSame([
            'app' => [
                'env' => 'test',
                'debug' => true,
            ],
            'db' => [
                'host' => 'mysql',
                'port' => 3306,
                'name' => 'stockflow',
                'user' => 'stockflow',
                'password' => 'secret',
            ],
            'redis' => [
                'host' => 'redis',
                'port' => 6379,
            ],
            'logger' => [
                'name' => 'stockflow',
                'stream' => 'php://memory',
                'level' => Level::Debug,
            ],
        ], $container->get('settings'));
    }

    #[Test]
    public function container_provides_a_psr_logger(): void
    {
        $container = require dirname(__DIR__, 2) . '/config/bootstrap.php';
        self::assertInstanceOf(ContainerInterface::class, $container);

        self::assertInstanceOf(LoggerInterface::class, $container->get(LoggerInterface::class));
    }
}
