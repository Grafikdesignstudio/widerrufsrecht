<?php

declare(strict_types=1);

use Database\Seeders\ApiKeysSeeder;
use Doctrine\DBAL\DriverManager;
use Widerrufsrecht\Api\Support\Env;

require_once __DIR__ . '/../../vendor/autoload.php';

// Load environment variables
Env::load(__DIR__ . '/../../');

// Database connection
$connectionParams = [
    'driver'   => Env::getString('DB_DRIVER', 'pdo_mysql'),
    'host'     => Env::getString('DB_HOST', 'localhost'),
    'port'     => Env::getInt('DB_PORT', 3306),
    'dbname'   => Env::getString('DB_DATABASE'),
    'user'     => Env::getString('DB_USERNAME'),
    'password' => Env::getString('DB_PASSWORD'),
    'charset'  => 'utf8mb4',
];

try {
    $connection = DriverManager::getConnection($connectionParams);

    echo "Running database seeders...\n\n";

    // Seed API keys
    $seeder = new ApiKeysSeeder($connection);
    $apiKeys = $seeder->run();

    echo "\nSeeding completed successfully!\n";
} catch (\Exception $e) {
    echo 'ERROR: Seeding failed: ' . $e->getMessage() . "\n";
    exit(1);
}
