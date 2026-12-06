<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Database;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;

/**
 * Base class for tests that use the test database (DB_TEST_NAME).
 *
 * Before the first database test of a run, TestDatabase resets the schema
 * from the migrations.
 *
 * Each test then runs inside a transaction that is rolled back afterwards,
 * so no data is left behind for the next test.
 */
abstract class DatabaseTestCase extends TestCase
{
    protected ContainerInterface $container;

    protected EntityManagerInterface $entityManager;

    public static function setUpBeforeClass(): void
    {
        TestDatabase::resetSchemaOnce();
    }

    protected function setUp(): void
    {
        $this->container = TestDatabase::createContainer();

        /** @var EntityManagerInterface $entityManager */
        $entityManager = $this->container->get(EntityManagerInterface::class);

        $this->entityManager = $entityManager;
        $this->entityManager->getConnection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        $connection = $this->entityManager->getConnection();

        if ($connection->isTransactionActive()) {
            $connection->rollBack();
        }

        $this->entityManager->close();
    }
}
