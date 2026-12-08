<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Indexes for the filters of GET /v1/orders. An extra migration.
 */
final class Version20261208100100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add indexes for the order list filters.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE INDEX idx_orders_customer_status ON orders (customer_id, status)');
        $this->addSql('CREATE INDEX idx_orders_status ON orders (status)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX idx_orders_customer_status ON orders');
        $this->addSql('DROP INDEX idx_orders_status ON orders');
    }
}
