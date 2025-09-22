<?php

declare(strict_types=1);

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Widerrufsrecht\Api\Domain\Licenses\KeyGenerator;

function createMockDatabase(): Connection {
	$db = DriverManager::getConnection(
		[
			'driver' => 'pdo_sqlite',
			'memory' => true,
		]
	);
	$db->executeStatement(
		'
        CREATE TABLE licenses (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            key VARCHAR(32) UNIQUE,
            created_at DATETIME
        )
    '
	);

	return $db;
}

test(
	'generates valid license key format',
	function () {
		$db        = createMockDatabase();
		$generator = new KeyGenerator( $db );
		$key       = $generator->generate();

		expect( $key )->toMatch( '/^[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}$/' );
	}
);

test(
	'validates correct key format',
	function () {
		$db        = createMockDatabase();
		$generator = new KeyGenerator( $db );

		expect( $generator->isValidFormat( 'ABCD-1234-EFGH-5678' ) )->toBeTrue();
		expect( $generator->isValidFormat( 'abcd-1234-efgh-5678' ) )->toBeTrue(); // Should handle lowercase
	}
);

test(
	'rejects invalid key formats',
	function () {
		$db        = createMockDatabase();
		$generator = new KeyGenerator( $db );

		expect( $generator->isValidFormat( 'ABC-1234-EFGH-5678' ) )->toBeFalse(); // Too short
		expect( $generator->isValidFormat( 'ABCD-1234-EFGH-567' ) )->toBeFalse(); // Too short
		expect( $generator->isValidFormat( 'ABCD-1234-EFGH-5678-9' ) )->toBeFalse(); // Too long
		expect( $generator->isValidFormat( 'ABCD@1234@EFGH@5678' ) )->toBeFalse(); // Invalid chars
		expect( $generator->isValidFormat( '' ) )->toBeFalse(); // Empty
	}
);

test(
	'normalizes license key format',
	function () {
		$db        = createMockDatabase();
		$generator = new KeyGenerator( $db );

		expect( $generator->normalizeKey( 'abcd1234efgh5678' ) )->toBe( 'ABCD-1234-EFGH-5678' );
		expect( $generator->normalizeKey( 'ABCD1234EFGH5678' ) )->toBe( 'ABCD-1234-EFGH-5678' );
		expect( $generator->normalizeKey( 'abcd-1234-efgh-5678' ) )->toBe( 'ABCD-1234-EFGH-5678' );
	}
);

test(
	'throws exception for invalid key in normalize',
	function () {
		$db        = createMockDatabase();
		$generator = new KeyGenerator( $db );

		expect( fn () => $generator->normalizeKey( 'invalid' ) )
		->toThrow( InvalidArgumentException::class, 'Invalid license key format' );
	}
);
