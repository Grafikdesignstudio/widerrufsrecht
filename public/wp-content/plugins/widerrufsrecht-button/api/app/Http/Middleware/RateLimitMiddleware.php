<?php

declare(strict_types=1);

namespace Widerrufsrecht\Api\Http\Middleware;

use Doctrine\DBAL\Connection;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Slim\Exception\HttpTooManyRequestsException;
use Widerrufsrecht\Api\Support\Clock;
use Widerrufsrecht\Api\Support\Env;

class RateLimitMiddleware implements MiddlewareInterface
{
    private const RATE_LIMIT_TABLE = 'rate_limits';

    public function __construct(
        private Connection $db,
        private LoggerInterface $logger
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $path = $request->getUri()->getPath();

        // Skip rate limiting for health checks
        if ('/health' === $path) {
            return $handler->handle($request);
        }

        $identifier = $this->getIdentifier($request);
        $limit = Env::getInt('RATE_LIMIT_PER_MINUTE', 120);

        if (!$this->checkRateLimit($identifier, $limit)) {
            $this->logger->warning('Rate limit exceeded', [
                'identifier' => $identifier,
                'limit'      => $limit,
                'path'       => $path,
            ]);

            throw new HttpTooManyRequestsException($request, 'Rate limit exceeded');
        }

        $response = $handler->handle($request);

        // Add rate limit headers
        $remaining = $this->getRemainingRequests($identifier, $limit);

        return $response
            ->withHeader('X-RateLimit-Limit', (string) $limit)
            ->withHeader('X-RateLimit-Remaining', (string) max(0, $remaining))
            ->withHeader('X-RateLimit-Reset', (string) (time() + 60));
    }

    private function getIdentifier(ServerRequestInterface $request): string
    {
        // Use API key name if available, otherwise IP address
        $apiKey = $request->getAttribute('api_key');
        if ($apiKey) {
            return 'api_key:' . $apiKey['name'];
        }

        $serverParams = $request->getServerParams();
        $ip = $serverParams['HTTP_X_FORWARDED_FOR'] ??
              $serverParams['HTTP_X_REAL_IP'] ??
              $serverParams['REMOTE_ADDR'] ??
              'unknown';

        return 'ip:' . $ip;
    }

    private function checkRateLimit(string $identifier, int $limit): bool
    {
        $now = Clock::now();
        $windowStart = $now->modify('-1 minute');

        try {
            // Create table if it doesn't exist
            $this->createRateLimitTableIfNotExists();

            // Clean old entries
            $this->db->executeStatement(
                'DELETE FROM ' . self::RATE_LIMIT_TABLE . ' WHERE created_at < ?',
                [$windowStart->format('Y-m-d H:i:s')]
            );

            // Count current requests
            $count = $this->db->fetchOne(
                'SELECT COUNT(*) FROM ' . self::RATE_LIMIT_TABLE . ' WHERE identifier = ? AND created_at >= ?',
                [$identifier, $windowStart->format('Y-m-d H:i:s')]
            );

            if ($count >= $limit) {
                return false;
            }

            // Record this request
            $this->db->executeStatement(
                'INSERT INTO ' . self::RATE_LIMIT_TABLE . ' (identifier, created_at) VALUES (?, ?)',
                [$identifier, $now->format('Y-m-d H:i:s')]
            );

            return true;
        } catch (\Exception $e) {
            $this->logger->error('Rate limit check failed', [
                'identifier' => $identifier,
                'error'      => $e->getMessage(),
            ]);

            // On error, allow request to proceed
            return true;
        }
    }

    private function getRemainingRequests(string $identifier, int $limit): int
    {
        $now = Clock::now();
        $windowStart = $now->modify('-1 minute');

        try {
            $count = $this->db->fetchOne(
                'SELECT COUNT(*) FROM ' . self::RATE_LIMIT_TABLE . ' WHERE identifier = ? AND created_at >= ?',
                [$identifier, $windowStart->format('Y-m-d H:i:s')]
            );

            return max(0, $limit - $count);
        } catch (\Exception) {
            return $limit;
        }
    }

    private function createRateLimitTableIfNotExists(): void
    {
        $schema = $this->db->getSchemaManager();

        if (!$schema->tablesExist([self::RATE_LIMIT_TABLE])) {
            $this->db->executeStatement('
                CREATE TABLE ' . self::RATE_LIMIT_TABLE . ' (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    identifier VARCHAR(255) NOT NULL,
                    created_at DATETIME NOT NULL,
                    INDEX idx_identifier_time (identifier, created_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ');
        }
    }
}
