<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261122150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the products table.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE products (id CHAR(36) NOT NULL, sku VARCHAR(32) NOT NULL, name VARCHAR(200) NOT NULL, active TINYINT NOT NULL, price_amount INT UNSIGNED NOT NULL, price_currency CHAR(3) NOT NULL, category_id CHAR(36) NOT NULL, UNIQUE INDEX uniq_products_sku (sku), INDEX IDX_B3BA5A5A12469DE2 (category_id), PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE products ADD CONSTRAINT FK_B3BA5A5A12469DE2 FOREIGN KEY (category_id) REFERENCES categories (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE products');
    }
}
