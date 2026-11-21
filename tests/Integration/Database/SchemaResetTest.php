<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Database;

use Doctrine\Migrations\DependencyFactory;
use PHPUnit\Framework\Attributes\Test;
use Psr\Container\ContainerInterface;

/**
 * Checks what DatabaseTestCase::setUpBeforeClass() did before these tests ran.
 */
final class SchemaResetTest extends DatabaseTestCase
{
    #[Test]
    public function the_migrations_table_exists_in_the_test_database(): void
    {
        $count = $this->entityManager->getConnection()->fetchOne('SELECT COUNT(*) FROM doctrine_migration_versions');

        self::assertIsNumeric($count);
    }

    #[Test]
    public function every_migration_has_been_applied(): void
    {
        /** @var ContainerInterface $container */
        $container = require dirname(__DIR__, 3) . '/config/bootstrap.php';

        /** @var DependencyFactory $dependencyFactory */
        $dependencyFactory = $container->get(DependencyFactory::class);

        self::assertCount(0, $dependencyFactory->getMigrationStatusCalculator()->getNewMigrations());
    }
}
