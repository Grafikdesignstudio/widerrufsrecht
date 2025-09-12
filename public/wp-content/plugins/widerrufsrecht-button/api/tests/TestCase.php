<?php

declare(strict_types=1);

namespace Widerrufsrecht\Api\Tests;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Monolog\Handler\NullHandler;
use Monolog\Logger;
use PHPUnit\Framework\TestCase as BaseTestCase;
use Psr\Log\LoggerInterface;
use Widerrufsrecht\Api\Support\Env;

abstract class TestCase extends BaseTestCase
{
    protected Connection $db;
    protected LoggerInterface $logger;

    protected function setUp(): void
    {
        parent::setUp();

        // Load test environment
        if (!Env::isDevelopment()) {
            Env::load(__DIR__ . '/../');
        }

        $this->setupDatabase();
        $this->setupLogger();
    }

    protected function setupDatabase(): void
    {
        // Use in-memory SQLite for tests
        $this->db = DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true,
        ]);

        $this->createTestTables();
    }

    protected function setupLogger(): void
    {
        $this->logger = new Logger('test');
        $this->logger->pushHandler(new NullHandler());
    }

    protected function createTestTables(): void
    {
        // Create licenses table
        $this->db->executeStatement('
            CREATE TABLE licenses (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                key VARCHAR(32) UNIQUE,
                plan VARCHAR(20),
                customer_email VARCHAR(190),
                duration_months INTEGER DEFAULT 12,
                auto_renew BOOLEAN DEFAULT 1,
                status VARCHAR(20) DEFAULT "active",
                portal_token VARCHAR(64),
                expires_at DATETIME,
                order_id VARCHAR(64),
                item_id VARCHAR(64),
                sku VARCHAR(64),
                created_at DATETIME,
                updated_at DATETIME
            )
        ');

        // Create license_activations table
        $this->db->executeStatement('
            CREATE TABLE license_activations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                license_key VARCHAR(32),
                domain VARCHAR(190),
                user_agent VARCHAR(255),
                ip BLOB,
                created_at DATETIME,
                UNIQUE(license_key, domain)
            )
        ');

        // Create api_keys table
        $this->db->executeStatement('
            CREATE TABLE api_keys (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name VARCHAR(64),
                type VARCHAR(20),
                token_hash VARCHAR(64) UNIQUE,
                scopes TEXT,
                created_at DATETIME,
                last_used_at DATETIME
            )
        ');

        // Create webhooks table
        $this->db->executeStatement('
            CREATE TABLE webhooks (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                event VARCHAR(64),
                payload TEXT,
                signature VARCHAR(128),
                processed_at DATETIME,
                created_at DATETIME
            )
        ');
    }

    protected function tearDown(): void
    {
        if (isset($this->db)) {
            $this->db->close();
        }

        parent::tearDown();
    }
}
