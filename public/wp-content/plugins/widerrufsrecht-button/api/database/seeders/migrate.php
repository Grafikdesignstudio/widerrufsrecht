<?php

declare(strict_types=1);

use Doctrine\DBAL\DriverManager;
use Doctrine\Migrations\Configuration\Connection\ExistingConnection;
use Doctrine\Migrations\Configuration\Migration\PhpFile;
use Doctrine\Migrations\DependencyFactory;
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

    // Migration configuration
    $config = new PhpFile(__DIR__ . '/../../migrations-config.php');
    $dependencyFactory = DependencyFactory::fromConnection($config, new ExistingConnection($connection));

    echo "Running database migrations...\n\n";

    // Get migration service
    $migrator = $dependencyFactory->getMigrator();
    $availableMigrations = $dependencyFactory->getMigrationRepository()->getMigrations();

    if (empty($availableMigrations->getItems())) {
        echo "No migrations found.\n";
        exit(0);
    }

    // Execute migrations
    $plan = $dependencyFactory->getMigrationPlanCalculator()->getPlanUntilExecuted();
    
    if (count($plan->getItems()) === 0) {
        echo "No migrations to execute.\n";
    } else {
        $migrator->migrate($plan);
        echo "Migrations executed successfully!\n";
        echo 'Migrations executed: ' . count($plan->getItems()) . "\n";
        
        foreach ($plan->getItems() as $planItem) {
            echo '  - ' . $planItem->getVersion() . "\n";
        }
    }

    echo "\nDatabase schema is now up to date.\n";
} catch (\Exception $e) {
    echo 'ERROR: Migration failed: ' . $e->getMessage() . "\n";
    exit(1);
}
