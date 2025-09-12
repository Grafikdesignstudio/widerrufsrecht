<?php

declare(strict_types=1);

namespace Database\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20231201000005 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create orders table (optional mirror for reconciliation)';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->createTable('orders');

        $table->addColumn('id', 'integer', ['unsigned' => true, 'autoincrement' => true]);
        $table->addColumn('shop_order_id', 'string', ['length' => 64]);
        $table->addColumn('customer_email', 'string', ['length' => 190]);
        $table->addColumn('status', 'string', ['length' => 32]);
        $table->addColumn('total', 'decimal', ['precision' => 10, 'scale' => 2]);
        $table->addColumn('currency', 'string', ['length' => 3]);
        $table->addColumn('created_at', 'datetime');

        $table->setPrimaryKey(['id']);
        $table->addUniqueIndex(['shop_order_id'], 'idx_orders_shop_order_id');
        $table->addIndex(['customer_email'], 'idx_orders_customer_email');
        $table->addIndex(['status'], 'idx_orders_status');
        $table->addIndex(['created_at'], 'idx_orders_created');
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('orders');
    }
}
