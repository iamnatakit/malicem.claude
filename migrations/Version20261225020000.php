<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261225020000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the outgoing email history and the message queue';
    }

    public function up(Schema $schema): void
    {
        $email = $schema->createTable('outgoing_email');
        $email->addColumn('id', 'integer', ['autoincrement' => true]);
        $email->setPrimaryKey(['id']);
        $email->addColumn('tenant_id', 'integer');
        $email->addColumn('contact_id', 'integer', ['notnull' => false]);
        $email->addColumn('recipient', 'string', ['length' => 180]);
        $email->addColumn('sender', 'string', ['length' => 180]);
        $email->addColumn('subject', 'string', ['length' => 200]);
        $email->addColumn('body', 'text');
        $email->addColumn('status', 'string', ['length' => 20]);
        $email->addColumn('created_at', 'datetime_immutable');
        $email->addColumn('sent_at', 'datetime_immutable', ['notnull' => false]);
        $email->addIndex(['tenant_id']);
        $email->addIndex(['contact_id']);
        $email->addForeignKeyConstraint('tenant', ['tenant_id'], ['id']);
        $email->addForeignKeyConstraint('contact', ['contact_id'], ['id'], ['onDelete' => 'SET NULL']);

        // The layout Symfony's Doctrine queue expects
        $queue = $schema->createTable('messenger_messages');
        $queue->addColumn('id', 'bigint', ['autoincrement' => true]);
        $queue->setPrimaryKey(['id']);
        $queue->addColumn('body', 'text');
        $queue->addColumn('headers', 'text');
        $queue->addColumn('queue_name', 'string', ['length' => 190]);
        $queue->addColumn('created_at', 'datetime_immutable');
        $queue->addColumn('available_at', 'datetime_immutable');
        $queue->addColumn('delivered_at', 'datetime_immutable', ['notnull' => false]);
        $queue->addIndex(['queue_name', 'available_at', 'delivered_at', 'id']);
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('messenger_messages');
        $schema->dropTable('outgoing_email');
    }
}
