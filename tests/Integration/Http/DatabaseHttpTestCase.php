<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Makamay\StockFlow\Tests\Integration\Database\TestDatabase;
use Psr\Container\ContainerInterface;
use Slim\App;

/**
 * Base class for HTTP tests of endpoints that read or write the database.
 *
 * Before the first database test of a run, TestDatabase resets the schema
 * from the migrations. Each test gets one app, used for all its requests,
 * and runs inside a transaction on that app's database connection that is
 * rolled back afterwards. The use cases' own transactions become savepoints
 * inside it, so nothing is left behind for the next test.
 *
 * When a use case fails, Doctrine closes the EntityManager, so a failing
 * request should be the last request of a test.
 */
abstract class DatabaseHttpTestCase extends HttpTestCase
{
    /** @var App<ContainerInterface> */
    protected App $app;

    /** The app's database connection, for checking what was saved. */
    protected Connection $connection;

    /**
     * The app's EntityManager. All requests of a test share it (in
     * production each request has its own), so after changing rows with
     * plain SQL, call clear() to make the next request read them again.
     */
    protected EntityManagerInterface $entityManager;

    public static function setUpBeforeClass(): void
    {
        TestDatabase::resetSchemaOnce();
    }

    protected function setUp(): void
    {
        $this->app = $this->createApp();

        /** @var EntityManagerInterface $entityManager */
        $entityManager = $this->app->getContainer()->get(EntityManagerInterface::class);

        $this->entityManager = $entityManager;
        $this->connection = $entityManager->getConnection();
        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        if ($this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }
    }
}
