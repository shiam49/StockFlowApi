<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration;

use Doctrine\Migrations\DependencyFactory;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\Driver\XmlDriver;
use Makamay\StockFlow\Application\Transaction\TransactionManager;
use Makamay\StockFlow\Infrastructure\Doctrine\DoctrineTransactionManager;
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

        // In the test environment the database name is DB_TEST_NAME.
        $testDatabaseName = $_ENV['DB_TEST_NAME'] ?? $_SERVER['DB_TEST_NAME'] ?? null;
        self::assertIsString($testDatabaseName);

        self::assertSame([
            'app' => [
                'env' => 'test',
                'debug' => true,
            ],
            'db' => [
                'host' => 'mysql',
                'port' => 3306,
                'name' => $testDatabaseName,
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

    #[Test]
    public function container_provides_a_doctrine_entity_manager_using_xml_mapping(): void
    {
        $container = require dirname(__DIR__, 2) . '/config/bootstrap.php';
        self::assertInstanceOf(ContainerInterface::class, $container);

        $entityManager = $container->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);

        $configuration = $entityManager->getConfiguration();
        self::assertInstanceOf(XmlDriver::class, $configuration->getMetadataDriverImpl());
        self::assertTrue($configuration->isNativeLazyObjectsEnabled());

        // Connection settings come from the db settings; no connection is opened here.
        $params = $entityManager->getConnection()->getParams();
        $testDatabaseName = $_ENV['DB_TEST_NAME'] ?? $_SERVER['DB_TEST_NAME'] ?? null;
        self::assertSame('mysql', $params['host'] ?? null);
        self::assertSame(3306, $params['port'] ?? null);
        self::assertSame($testDatabaseName, $params['dbname'] ?? null);
        self::assertSame('stockflow', $params['user'] ?? null);
    }

    #[Test]
    public function container_provides_doctrine_migrations_reading_the_migrations_folder(): void
    {
        $container = require dirname(__DIR__, 2) . '/config/bootstrap.php';
        self::assertInstanceOf(ContainerInterface::class, $container);

        $dependencyFactory = $container->get(DependencyFactory::class);
        self::assertInstanceOf(DependencyFactory::class, $dependencyFactory);

        self::assertSame(
            ['Makamay\\StockFlow\\Migrations' => dirname(__DIR__, 2) . '/migrations'],
            $dependencyFactory->getConfiguration()->getMigrationDirectories(),
        );
    }

    #[Test]
    public function container_provides_the_doctrine_transaction_manager(): void
    {
        $container = require dirname(__DIR__, 2) . '/config/bootstrap.php';
        self::assertInstanceOf(ContainerInterface::class, $container);

        self::assertInstanceOf(DoctrineTransactionManager::class, $container->get(TransactionManager::class));
    }
}
