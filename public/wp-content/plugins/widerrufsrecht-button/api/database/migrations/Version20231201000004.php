<?php

declare(strict_types=1);

namespace Database\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20231201000004 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create webhooks table';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->createTable('webhooks');

        $table->addColumn('id', 'integer', ['unsigned' => true, 'autoincrement' => true]);
        $table->addColumn('event', 'string', ['length' => 64]);
        $table->addColumn('payload', 'json');
        $table->addColumn('signature', 'string', ['length' => 128]);
        $table->addColumn('processed_at', 'datetime', ['notnull' => false]);
        $table->addColumn('created_at', 'datetime');

        $table->setPrimaryKey(['id']);
        $table->addIndex(['event'], 'idx_webhooks_event');
        $table->addIndex(['processed_at'], 'idx_webhooks_processed');
        $table->addIndex(['created_at'], 'idx_webhooks_created');
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('webhooks');
    }
}
