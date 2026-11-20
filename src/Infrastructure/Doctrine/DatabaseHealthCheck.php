<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Infrastructure\Doctrine;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception as DbalException;
use Makamay\StockFlow\Application\Health\HealthCheck;
use Psr\Log\LoggerInterface;

/**
 * Healthy when MySQL answers a trivial query.
 * The reason for a failure is logged, never returned to the client.
 */
final readonly class DatabaseHealthCheck implements HealthCheck
{
    public function __construct(
        private Connection $connection,
        private LoggerInterface $logger,
    ) {}

    public function isHealthy(): bool
    {
        try {
            $this->connection->executeQuery('SELECT 1');

            return true;
        } catch (DbalException $exception) {
            $this->logger->error('Database health check failed.', ['exception' => $exception]);

            return false;
        }
    }
}
