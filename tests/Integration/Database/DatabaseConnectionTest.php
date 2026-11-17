<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Database;

use PHPUnit\Framework\Attributes\Test;

final class DatabaseConnectionTest extends DatabaseTestCase
{
    #[Test]
    public function tests_use_the_test_database(): void
    {
        $databaseName = $this->entityManager->getConnection()->fetchOne('SELECT DATABASE()');

        self::assertSame($_ENV['DB_TEST_NAME'] ?? $_SERVER['DB_TEST_NAME'] ?? null, $databaseName);
    }

    #[Test]
    public function each_test_runs_inside_a_transaction(): void
    {
        self::assertTrue($this->entityManager->getConnection()->isTransactionActive());
    }
}
