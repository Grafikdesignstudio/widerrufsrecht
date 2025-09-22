<?php

declare(strict_types=1);

namespace Database\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20231201000001 extends AbstractMigration {

	public function getDescription(): string {
		return 'Create licenses table';
	}

	public function up( Schema $schema ): void {
		$table = $schema->createTable( 'licenses' );

		$table->addColumn(
			'id',
			'integer',
			[
				'unsigned'      => true,
				'autoincrement' => true,
			]
		);
		$table->addColumn( 'key', 'string', [ 'length' => 32 ] );
		$table->addColumn( 'plan', 'string', [ 'length' => 20 ] );
		$table->addColumn( 'customer_email', 'string', [ 'length' => 190 ] );
		$table->addColumn( 'duration_months', 'integer', [ 'default' => 12 ] );
		$table->addColumn( 'auto_renew', 'boolean', [ 'default' => true ] );
		$table->addColumn(
			'status',
			'string',
			[
				'length'  => 20,
				'default' => 'active',
			]
		);
		$table->addColumn( 'portal_token', 'string', [ 'length' => 64 ] );
		$table->addColumn( 'expires_at', 'datetime' );
		$table->addColumn(
			'order_id',
			'string',
			[
				'length'  => 64,
				'notnull' => false,
			]
		);
		$table->addColumn(
			'item_id',
			'string',
			[
				'length'  => 64,
				'notnull' => false,
			]
		);
		$table->addColumn(
			'sku',
			'string',
			[
				'length'  => 64,
				'notnull' => false,
			]
		);
		$table->addColumn( 'created_at', 'datetime' );
		$table->addColumn( 'updated_at', 'datetime' );

		$table->setPrimaryKey( [ 'id' ] );
		$table->addUniqueIndex( [ 'key' ], 'idx_licenses_key' );
		$table->addIndex( [ 'customer_email' ], 'idx_licenses_email' );
		$table->addIndex( [ 'status' ], 'idx_licenses_status' );
		$table->addIndex( [ 'expires_at' ], 'idx_licenses_expires' );
		$table->addIndex( [ 'order_id' ], 'idx_licenses_order_id' );
	}

	public function down( Schema $schema ): void {
		$schema->dropTable( 'licenses' );
	}
}
