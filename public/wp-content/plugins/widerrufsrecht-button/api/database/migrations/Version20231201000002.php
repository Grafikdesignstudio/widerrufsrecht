<?php

declare(strict_types=1);

namespace Database\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20231201000002 extends AbstractMigration {

	public function getDescription(): string {
		return 'Create license_activations table';
	}

	public function up( Schema $schema ): void {
		$table = $schema->createTable( 'license_activations' );

		$table->addColumn(
			'id',
			'integer',
			[
				'unsigned'      => true,
				'autoincrement' => true,
			]
		);
		$table->addColumn( 'license_key', 'string', [ 'length' => 32 ] );
		$table->addColumn( 'domain', 'string', [ 'length' => 190 ] );
		$table->addColumn(
			'user_agent',
			'string',
			[
				'length'  => 255,
				'notnull' => false,
			]
		);
		$table->addColumn(
			'ip',
			'binary',
			[
				'length'  => 16,
				'notnull' => false,
			]
		);
		$table->addColumn( 'created_at', 'datetime' );

		$table->setPrimaryKey( [ 'id' ] );
		$table->addIndex( [ 'license_key' ], 'idx_activations_license_key' );
		$table->addUniqueIndex( [ 'license_key', 'domain' ], 'idx_activations_unique' );
		$table->addIndex( [ 'created_at' ], 'idx_activations_created' );

		// Foreign key constraint
		$table->addForeignKeyConstraint( 'licenses', [ 'license_key' ], [ 'key' ], [ 'onDelete' => 'CASCADE' ] );
	}

	public function down( Schema $schema ): void {
		$schema->dropTable( 'license_activations' );
	}
}
