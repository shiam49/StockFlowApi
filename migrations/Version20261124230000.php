<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261124230000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the stock_items table with one row per existing product.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE stock_items (product_id CHAR(36) NOT NULL, on_hand INT UNSIGNED NOT NULL, reserved INT UNSIGNED NOT NULL, PRIMARY KEY (product_id))');
        $this->addSql('ALTER TABLE stock_items ADD CONSTRAINT FK_7D0EF5BC4584665A FOREIGN KEY (product_id) REFERENCES products (id)');

        // Every product has a stock item: products created before this
        // migration get one with quantity 0, like new products do.
        $this->addSql('INSERT INTO stock_items (product_id, on_hand, reserved) SELECT id, 0, 0 FROM products');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE stock_items');
    }
}
