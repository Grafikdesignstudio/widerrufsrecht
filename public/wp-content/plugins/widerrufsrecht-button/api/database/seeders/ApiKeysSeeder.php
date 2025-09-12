<?php

declare(strict_types=1);

namespace Database\Seeders;

use Doctrine\DBAL\Connection;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Widerrufsrecht\Api\Domain\ApiKeys\ApiKeyService;

class ApiKeysSeeder
{
    public function __construct(
        private Connection $db
    ) {
    }

    public function run(): array
    {
        // Create a simple logger for the seeder
        $logger = new Logger('seeder');
        $logger->pushHandler(new StreamHandler('php://stdout', Logger::INFO));

        $apiKeyService = new ApiKeyService($this->db, $logger);

        $apiKeys = [];

        try {
            // Create client API key (for plugin validation)
            $clientKey = $apiKeyService->createApiKey(
                'Default Client Key',
                'client',
                ['verify', 'activate']
            );
            $apiKeys['client'] = $clientKey;

            // Create sales API key (for server-to-server operations)
            $salesKey = $apiKeyService->createApiKey(
                'Default Sales Key',
                'sales',
                ['create', 'revoke', 'read']
            );
            $apiKeys['sales'] = $salesKey;

            echo "\n" . str_repeat('=', 80) . "\n";
            echo "API KEYS CREATED SUCCESSFULLY\n";
            echo str_repeat('=', 80) . "\n\n";

            echo "CLIENT API KEY (for WordPress plugin client sites):\n";
            echo "Name: {$clientKey['name']}\n";
            echo "Type: {$clientKey['type']}\n";
            echo "Token: {$clientKey['token']}\n";
            echo 'Scopes: ' . implode(', ', $clientKey['scopes']) . "\n\n";

            echo "SALES API KEY (for server-to-server license operations):\n";
            echo "Name: {$salesKey['name']}\n";
            echo "Type: {$salesKey['type']}\n";
            echo "Token: {$salesKey['token']}\n";
            echo 'Scopes: ' . implode(', ', $salesKey['scopes']) . "\n\n";

            echo str_repeat('=', 80) . "\n";
            echo "IMPORTANT: Save these tokens securely! They won't be displayed again.\n";
            echo str_repeat('=', 80) . "\n\n";

            echo "WordPress Plugin Configuration:\n";
            echo "- Go to WooCommerce → Widerrufsrecht Button → License tab\n";
            echo "- Set 'Client API Key': {$clientKey['token']}\n";
            echo "- Set 'Sales API Key': {$salesKey['token']}\n";
            echo "- Set 'Sales API Base URL': " . ($_ENV['APP_URL'] ?? 'https://api.widerrufsrecht.eu') . "\n";
            echo "- Set 'Webhook Secret': " . ($_ENV['WEBHOOK_SHARED_SECRET'] ?? 'your_webhook_secret_here') . "\n\n";

            return $apiKeys;
        } catch (\Exception $e) {
            echo 'ERROR: Failed to create API keys: ' . $e->getMessage() . "\n";
            throw $e;
        }
    }
}
