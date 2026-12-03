<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Database;

use Makamay\StockFlow\Application\Transaction\ConflictingWriteException;
use Makamay\StockFlow\Infrastructure\Doctrine\DoctrineTransactionManager;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;

/**
 * Runs inside the transaction DatabaseTestCase opens, so the manager's own
 * transaction is nested (a savepoint) and everything is rolled back after
 * each test.
 */
final class DoctrineTransactionManagerTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // A temporary table does not end the open transaction (normal
        // CREATE TABLE would) and disappears when the connection closes.
        $this->entityManager->getConnection()->executeStatement(
            'CREATE TEMPORARY TABLE transaction_test (id INT NOT NULL, PRIMARY KEY (id))',
        );
    }

    #[Test]
    public function it_keeps_the_work_and_returns_the_result_when_the_operation_succeeds(): void
    {
        $manager = new DoctrineTransactionManager($this->entityManager);

        $insertedRows = $manager->transactional(fn(): int|string => $this->insertRow());

        self::assertSame(1, $insertedRows);
        self::assertSame(1, $this->countRows());
    }

    #[Test]
    public function it_rolls_back_and_rethrows_when_the_operation_throws(): void
    {
        $manager = new DoctrineTransactionManager($this->entityManager);

        try {
            $manager->transactional(fn(): int|string => $this->insertRowAndFail());
            self::fail('The exception was not rethrown.');
        } catch (RuntimeException $exception) {
            self::assertSame('Failed after the insert.', $exception->getMessage());
        }

        self::assertSame(0, $this->countRows());
    }

    #[Test]
    public function a_unique_index_violation_becomes_a_conflicting_write_exception(): void
    {
        $manager = new DoctrineTransactionManager($this->entityManager);
        $this->insertRow();

        try {
            // Like a second request saving the same unique value.
            $manager->transactional(fn(): int|string => $this->insertRow());
            self::fail('Expected a ConflictingWriteException.');
        } catch (ConflictingWriteException $exception) {
            self::assertSame('Another request saved conflicting data at the same moment. Please retry.', $exception->getMessage());
        }

        self::assertSame(1, $this->countRows());
    }

    /**
     * @return int|numeric-string the number of inserted rows, as DBAL returns it
     */
    private function insertRow(): int|string
    {
        return $this->entityManager->getConnection()->insert('transaction_test', ['id' => 1]);
    }

    /**
     * @return int|numeric-string
     */
    private function insertRowAndFail(): int|string
    {
        $this->insertRow();

        throw new RuntimeException('Failed after the insert.');
    }

    private function countRows(): int
    {
        $count = $this->entityManager->getConnection()->fetchOne('SELECT COUNT(*) FROM transaction_test');
        self::assertIsNumeric($count);

        return (int) $count;
    }
}
