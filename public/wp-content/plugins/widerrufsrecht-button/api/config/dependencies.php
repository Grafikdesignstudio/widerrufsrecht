<?php

declare(strict_types=1);

use DI\Container;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Monolog\Processor\UidProcessor;
use Psr\Log\LoggerInterface;
use Widerrufsrecht\Api\Domain\ApiKeys\ApiKeyService;
use Widerrufsrecht\Api\Domain\Licenses\DomainRules;
use Widerrufsrecht\Api\Domain\Licenses\KeyGenerator;
use Widerrufsrecht\Api\Domain\Licenses\LicenseService;
use Widerrufsrecht\Api\Domain\Webhooks\WebhookVerifier;
use Widerrufsrecht\Api\Support\Env;

return function (Container $container) {
    // Database connection
    $container->set(Connection::class, function () {
        $connectionParams = [
            'driver'        => Env::getString('DB_DRIVER', 'pdo_mysql'),
            'host'          => Env::getString('DB_HOST', 'localhost'),
            'port'          => Env::getInt('DB_PORT', 3306),
            'dbname'        => Env::getString('DB_DATABASE'),
            'user'          => Env::getString('DB_USERNAME'),
            'password'      => Env::getString('DB_PASSWORD'),
            'charset'       => 'utf8mb4',
            'driverOptions' => [
                \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                \PDO::ATTR_EMULATE_PREPARES   => false,
            ],
        ];

        return DriverManager::getConnection($connectionParams);
    });

    // Logger
    $container->set(LoggerInterface::class, function () {
        $logger = new Logger('widerruf-api');

        // Add unique request ID to all log entries
        $logger->pushProcessor(new UidProcessor());

        if (Env::isDevelopment()) {
            $logger->pushHandler(new StreamHandler('php://stdout', Logger::DEBUG));
        }

        $logLevel = match (strtoupper(Env::getString('LOG_LEVEL', 'INFO'))) {
            'DEBUG'   => Logger::DEBUG,
            'INFO'    => Logger::INFO,
            'WARNING' => Logger::WARNING,
            'ERROR'   => Logger::ERROR,
            default   => Logger::INFO,
        };

        $logger->pushHandler(new RotatingFileHandler(
            __DIR__ . '/../storage/logs/api.log',
            30, // Keep 30 days
            $logLevel
        ));

        return $logger;
    });

    // Domain services
    $container->set(KeyGenerator::class, function (Container $c) {
        return new KeyGenerator($c->get(Connection::class));
    });

    $container->set(DomainRules::class, function () {
        return new DomainRules(
            Env::getBool('ALLOW_DEV_DOMAINS', true),
            Env::getArray('DEV_DOMAIN_PATTERNS', ['localhost', '127.0.0.1', '.local', '.test'])
        );
    });

    $container->set(LicenseService::class, function (Container $c) {
        return new LicenseService(
            $c->get(Connection::class),
            $c->get(KeyGenerator::class),
            $c->get(DomainRules::class),
            $c->get(LoggerInterface::class)
        );
    });

    $container->set(ApiKeyService::class, function (Container $c) {
        return new ApiKeyService(
            $c->get(Connection::class),
            $c->get(LoggerInterface::class)
        );
    });

    $container->set(WebhookVerifier::class, function () {
        return new WebhookVerifier(Env::required('WEBHOOK_SHARED_SECRET'));
    });
};
