<?php

declare(strict_types=1);

use Doctrine\DBAL\DriverManager;
use Doctrine\Migrations\Configuration\Connection\ExistingConnection;
use Doctrine\Migrations\Configuration\Migration\PhpFile;
use Doctrine\Migrations\DependencyFactory;
use Widerrufsrecht\Api\Support\Env;

require_once __DIR__ . '/vendor/autoload.php';

// Load environment variables
Env::load( __DIR__ );

// Database connection
$connectionParams = [
	'driver'   => Env::getString( 'DB_DRIVER', 'pdo_mysql' ),
	'host'     => Env::getString( 'DB_HOST', 'localhost' ),
	'port'     => Env::getInt( 'DB_PORT', 3306 ),
	'dbname'   => Env::getString( 'DB_DATABASE' ),
	'user'     => Env::getString( 'DB_USERNAME' ),
	'password' => Env::getString( 'DB_PASSWORD' ),
	'charset'  => 'utf8mb4',
];

$connection = DriverManager::getConnection( $connectionParams );

// Migration configuration
$config = new PhpFile( __DIR__ . '/migrations-config.php' );

return DependencyFactory::fromConnection( $config, new ExistingConnection( $connection ) );
