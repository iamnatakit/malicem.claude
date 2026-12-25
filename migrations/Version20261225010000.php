<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** First of two steps: the next migration fills tenant_id in and makes it required. */
final class Version20261225010000 extends AbstractMigration
{
    private const TABLES = ['app_user', 'company', 'contact', 'deal'];

    public function getDescription(): string
    {
        return 'Create the tenant table and add tenant_id to users and records';
    }

    public function up(Schema $schema): void
    {
        $tenant = $schema->createTable('tenant');
        $tenant->addColumn('id', 'integer', ['autoincrement' => true]);
        $tenant->setPrimaryKey(['id']);
        $tenant->addColumn('name', 'string', ['length' => 180]);
        $tenant->addColumn('created_at', 'datetime_immutable');
        $tenant->addUniqueIndex(['name']);

        foreach (self::TABLES as $name) {
            $table = $schema->getTable($name);
            $table->addColumn('tenant_id', 'integer', ['notnull' => false]);
            $table->addIndex(['tenant_id']);
            $table->addForeignKeyConstraint('tenant', ['tenant_id'], ['id']);
        }
    }

    public function down(Schema $schema): void
    {
        // Without tenant_id every user would see every tenant's records.
        $this->throwIrreversibleMigrationException('Removing tenants would mix their data together. Restore a backup instead.');
    }
}
