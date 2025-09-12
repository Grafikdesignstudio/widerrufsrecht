<?php

declare(strict_types=1);

namespace Database\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20231201000003 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create api_keys table';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->createTable('api_keys');

        $table->addColumn('id', 'integer', ['unsigned' => true, 'autoincrement' => true]);
        $table->addColumn('name', 'string', ['length' => 64]);
        $table->addColumn('type', 'string', ['length' => 20]);
        $table->addColumn('token_hash', 'string', ['length' => 64]);
        $table->addColumn('scopes', 'json');
        $table->addColumn('created_at', 'datetime');
        $table->addColumn('last_used_at', 'datetime', ['notnull' => false]);

        $table->setPrimaryKey(['id']);
        $table->addUniqueIndex(['token_hash'], 'idx_api_keys_token_hash');
        $table->addIndex(['type'], 'idx_api_keys_type');
        $table->addIndex(['created_at'], 'idx_api_keys_created');
        $table->addIndex(['last_used_at'], 'idx_api_keys_last_used');
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('api_keys');
    }
}
