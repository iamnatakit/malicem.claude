<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\Migrations\AbstractMigration;

/** Uses the schema API instead of raw SQL so it runs on SQLite, PostgreSQL and MySQL alike. */
final class Version20261225000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the user, company, contact and deal tables';
    }

    public function up(Schema $schema): void
    {
        $user = $this->createTable($schema, 'app_user');
        $user->addColumn('email', 'string', ['length' => 180]);
        $user->addColumn('roles', 'json');
        $user->addColumn('password', 'string', ['length' => 255]);
        $user->addUniqueIndex(['email']);

        $company = $this->createTable($schema, 'company');
        $company->addColumn('name', 'string', ['length' => 180]);
        $company->addColumn('website', 'string', ['length' => 255, 'notnull' => false]);
        $company->addColumn('phone', 'string', ['length' => 50, 'notnull' => false]);
        $company->addColumn('industry', 'string', ['length' => 100, 'notnull' => false]);
        $company->addColumn('notes', 'text', ['notnull' => false]);
        $company->addColumn('created_at', 'datetime_immutable');

        $contact = $this->createTable($schema, 'contact');
        $contact->addColumn('first_name', 'string', ['length' => 100]);
        $contact->addColumn('last_name', 'string', ['length' => 100]);
        $contact->addColumn('email', 'string', ['length' => 180, 'notnull' => false]);
        $contact->addColumn('phone', 'string', ['length' => 50, 'notnull' => false]);
        $contact->addColumn('job_title', 'string', ['length' => 100, 'notnull' => false]);
        $contact->addColumn('notes', 'text', ['notnull' => false]);
        $contact->addColumn('created_at', 'datetime_immutable');
        $this->addOptionalReference($contact, 'company');

        $deal = $this->createTable($schema, 'deal');
        $deal->addColumn('title', 'string', ['length' => 180]);
        $deal->addColumn('amount', 'decimal', ['precision' => 12, 'scale' => 2]);
        $deal->addColumn('stage', 'string', ['length' => 20]);
        $deal->addColumn('expected_close_date', 'date_immutable', ['notnull' => false]);
        $deal->addColumn('notes', 'text', ['notnull' => false]);
        $deal->addColumn('created_at', 'datetime_immutable');
        $this->addOptionalReference($deal, 'company');
        $this->addOptionalReference($deal, 'contact');
    }

    public function down(Schema $schema): void
    {
        foreach (['deal', 'contact', 'company', 'app_user'] as $table) {
            $schema->dropTable($table);
        }
    }

    private function createTable(Schema $schema, string $name): Table
    {
        $table = $schema->createTable($name);
        $table->addColumn('id', 'integer', ['autoincrement' => true]);
        $table->setPrimaryKey(['id']);

        return $table;
    }

    private function addOptionalReference(Table $table, string $target): void
    {
        $column = $target.'_id';
        $table->addColumn($column, 'integer', ['notnull' => false]);
        $table->addIndex([$column]);
        $table->addForeignKeyConstraint($target, [$column], ['id'], ['onDelete' => 'SET NULL']);
    }
}
