<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261125170100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the order_lines table.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE order_lines (id CHAR(36) NOT NULL, order_id CHAR(36) NOT NULL, product_id CHAR(36) NOT NULL, quantity INT UNSIGNED NOT NULL, unit_price_amount INT UNSIGNED NOT NULL, unit_price_currency CHAR(3) NOT NULL, UNIQUE INDEX uniq_order_lines_order_product (order_id, product_id), INDEX IDX_CC9FF86B8D9F6D38 (order_id), INDEX IDX_CC9FF86B4584665A (product_id), PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE order_lines ADD CONSTRAINT FK_CC9FF86B8D9F6D38 FOREIGN KEY (order_id) REFERENCES orders (id)');
        $this->addSql('ALTER TABLE order_lines ADD CONSTRAINT FK_CC9FF86B4584665A FOREIGN KEY (product_id) REFERENCES products (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE order_lines');
    }
}
