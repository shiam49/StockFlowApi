<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261121180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the categories table.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE categories (id CHAR(36) NOT NULL, name VARCHAR(100) NOT NULL, UNIQUE INDEX uniq_categories_name (name), PRIMARY KEY (id))');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE categories');
    }
}
