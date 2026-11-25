<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261125130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the customers table.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE customers (id CHAR(36) NOT NULL, name VARCHAR(200) NOT NULL, email VARCHAR(254) NOT NULL, UNIQUE INDEX uniq_customers_email (email), PRIMARY KEY (id))');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE customers');
    }
}
