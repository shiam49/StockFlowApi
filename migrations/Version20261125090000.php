<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261125090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the stock_movements table.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE stock_movements (id CHAR(36) NOT NULL, product_id CHAR(36) NOT NULL, quantity_change INT NOT NULL, reason VARCHAR(20) NOT NULL, on_hand_after INT UNSIGNED NOT NULL, occurred_at DATETIME NOT NULL, INDEX IDX_A0BE93C94584665A (product_id), PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE stock_movements ADD CONSTRAINT FK_A0BE93C94584665A FOREIGN KEY (product_id) REFERENCES products (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE stock_movements');
    }
}
