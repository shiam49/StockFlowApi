<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202230000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the idempotency_keys table.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE idempotency_keys (idempotency_key VARCHAR(255) NOT NULL, request_hash CHAR(64) NOT NULL, order_id CHAR(36) NOT NULL, created_at DATETIME NOT NULL, INDEX IDX_F3C9CAF98D9F6D38 (order_id), PRIMARY KEY (idempotency_key))');
        $this->addSql('ALTER TABLE idempotency_keys ADD CONSTRAINT FK_F3C9CAF98D9F6D38 FOREIGN KEY (order_id) REFERENCES orders (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE idempotency_keys');
    }
}
