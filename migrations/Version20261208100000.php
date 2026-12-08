<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Indexes for the filters of GET /v1/products. An extra migration.
 */
final class Version20261208100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add indexes for the product list filters.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE INDEX idx_products_category_active ON products (category_id, active)');
        $this->addSql('CREATE INDEX idx_products_active ON products (active)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX idx_products_category_active ON products');
        $this->addSql('DROP INDEX idx_products_active ON products');
    }
}
