<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261225010100 extends AbstractMigration
{
    private const TABLES = ['app_user', 'company', 'contact', 'deal'];

    public function getDescription(): string
    {
        return 'Move existing users and records into one tenant and make tenant_id required';
    }

    public function up(Schema $schema): void
    {
        // These statements run before the schema change below. A new, empty database gets no tenant.
        $hasRows = implode(' OR ', array_map(static fn (string $table) => "EXISTS (SELECT 1 FROM $table)", self::TABLES));
        $this->addSql("INSERT INTO tenant (name, created_at) SELECT 'องค์กรหลัก', CURRENT_TIMESTAMP WHERE $hasRows");

        foreach (self::TABLES as $table) {
            $this->addSql("UPDATE $table SET tenant_id = (SELECT MIN(id) FROM tenant) WHERE tenant_id IS NULL");
            $schema->getTable($table)->getColumn('tenant_id')->setNotnull(true);
        }
    }

    public function down(Schema $schema): void
    {
        foreach (self::TABLES as $table) {
            $schema->getTable($table)->getColumn('tenant_id')->setNotnull(false);
        }
    }
}
