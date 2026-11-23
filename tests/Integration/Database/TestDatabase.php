<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Database;

use Doctrine\Migrations\DependencyFactory;
use Doctrine\Migrations\Tools\Console\Command\MigrateCommand;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Container\ContainerInterface;
use RuntimeException;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

/**
 * Prepares the test database (DB_TEST_NAME) for DatabaseTestCase and
 * DatabaseHttpTestCase.
 *
 * Before the first database test of a run, the schema is reset: every
 * table is dropped and all migrations run, so tests always start from
 * the schema the migrations describe.
 */
final class TestDatabase
{
    private static bool $schemaIsReset = false;

    public static function resetSchemaOnce(): void
    {
        if (self::$schemaIsReset) {
            return;
        }

        self::resetSchema(self::createContainer());
        self::$schemaIsReset = true;
    }

    public static function createContainer(): ContainerInterface
    {
        /** @var ContainerInterface $container */
        $container = require dirname(__DIR__, 3) . '/config/bootstrap.php';

        return $container;
    }

    private static function resetSchema(ContainerInterface $container): void
    {
        // Guard: only ever drop tables in the test environment, whose
        // database is DB_TEST_NAME (config/settings.php makes sure of that).
        /** @var array{app: array{env: string}} $settings */
        $settings = $container->get('settings');

        if ($settings['app']['env'] !== 'test') {
            throw new RuntimeException('The schema is only reset in the test environment.');
        }

        /** @var EntityManagerInterface $entityManager */
        $entityManager = $container->get(EntityManagerInterface::class);
        $connection = $entityManager->getConnection();
        $platform = $connection->getDatabasePlatform();

        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 0');

        foreach ($connection->createSchemaManager()->introspectTableNames() as $tableName) {
            $connection->executeStatement('DROP TABLE ' . $tableName->toSQL($platform));
        }

        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 1');

        // Same as "bin/console migrations:migrate --no-interaction --allow-no-migration".
        /** @var DependencyFactory $dependencyFactory */
        $dependencyFactory = $container->get(DependencyFactory::class);

        $input = new ArrayInput(['--allow-no-migration' => true]);
        $input->setInteractive(false);
        $output = new BufferedOutput();

        if ((new MigrateCommand($dependencyFactory))->run($input, $output) !== 0) {
            throw new RuntimeException("Migrating the test database failed:\n" . $output->fetch());
        }
    }
}
