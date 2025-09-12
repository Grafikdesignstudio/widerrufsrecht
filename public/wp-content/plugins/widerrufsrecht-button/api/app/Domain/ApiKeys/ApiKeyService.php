<?php

declare(strict_types=1);

namespace Widerrufsrecht\Api\Domain\ApiKeys;

use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Widerrufsrecht\Api\Support\Clock;

class ApiKeyService
{
    public function __construct(
        private Connection $db,
        private LoggerInterface $logger
    ) {
    }

    public function createApiKey(string $name, string $type, array $scopes = []): array
    {
        $this->validateCreateData($name, $type, $scopes);

        $token = bin2hex(random_bytes(32)); // 64 character hex string
        $tokenHash = hash('sha256', $token);
        $now = Clock::now();

        $keyData = [
            'name'       => $name,
            'type'       => $type,
            'token_hash' => $tokenHash,
            'scopes'     => json_encode($scopes),
            'created_at' => $now->format('Y-m-d H:i:s'),
        ];

        try {
            $this->db->insert('api_keys', $keyData);

            $this->logger->info('API key created', [
                'name'   => $name,
                'type'   => $type,
                'scopes' => $scopes,
            ]);

            return [
                'name'       => $name,
                'type'       => $type,
                'token'      => $token,
                'scopes'     => $scopes,
                'created_at' => $now->format('c'),
            ];
        } catch (\Exception $e) {
            $this->logger->error('Failed to create API key', [
                'name'  => $name,
                'type'  => $type,
                'error' => $e->getMessage(),
            ]);
            throw new \RuntimeException('Failed to create API key: ' . $e->getMessage());
        }
    }

    public function validateToken(string $token): array
    {
        if (empty($token) || 64 !== strlen($token)) {
            throw new \InvalidArgumentException('Invalid token format');
        }

        $tokenHash = hash('sha256', $token);

        try {
            $apiKey = $this->db->fetchAssociative(
                'SELECT * FROM api_keys WHERE token_hash = ?',
                [$tokenHash]
            );

            if (!$apiKey) {
                throw new \InvalidArgumentException('Invalid API key');
            }

            // Update last used timestamp
            $this->updateLastUsed($apiKey['id']);

            return $apiKey;
        } catch (\Exception $e) {
            if ($e instanceof \InvalidArgumentException) {
                throw $e;
            }

            $this->logger->error('API key validation failed', [
                'error' => $e->getMessage(),
            ]);
            throw new \RuntimeException('Token validation failed');
        }
    }

    public function hasScope(array $apiKey, string $requiredScope): bool
    {
        $scopes = json_decode($apiKey['scopes'], true) ?? [];

        // Admin scope grants all permissions
        if (in_array('admin', $scopes, true)) {
            return true;
        }

        return in_array($requiredScope, $scopes, true);
    }

    public function validateScope(array $apiKey, string $requiredScope): void
    {
        if (!$this->hasScope($apiKey, $requiredScope)) {
            throw new \InvalidArgumentException('Insufficient scope for this operation');
        }
    }

    public function revokeApiKey(int $keyId): bool
    {
        try {
            $affected = $this->db->executeStatement(
                'DELETE FROM api_keys WHERE id = ?',
                [$keyId]
            );

            if ($affected > 0) {
                $this->logger->info('API key revoked', ['key_id' => $keyId]);
            }

            return $affected > 0;
        } catch (\Exception $e) {
            $this->logger->error('Failed to revoke API key', [
                'key_id' => $keyId,
                'error'  => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function listApiKeys(): array
    {
        try {
            return $this->db->fetchAllAssociative(
                'SELECT id, name, type, scopes, created_at, last_used_at FROM api_keys ORDER BY created_at DESC'
            );
        } catch (\Exception $e) {
            $this->logger->error('Failed to list API keys', [
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }

    private function updateLastUsed(int $keyId): void
    {
        try {
            $this->db->executeStatement(
                'UPDATE api_keys SET last_used_at = ? WHERE id = ?',
                [Clock::now()->format('Y-m-d H:i:s'), $keyId]
            );
        } catch (\Exception $e) {
            // Log but don't fail on this non-critical operation
            $this->logger->warning('Failed to update last_used_at', [
                'key_id' => $keyId,
                'error'  => $e->getMessage(),
            ]);
        }
    }

    private function validateCreateData(string $name, string $type, array $scopes): void
    {
        if (empty($name) || strlen($name) > 64) {
            throw new \InvalidArgumentException('Name must be 1-64 characters');
        }

        $validTypes = ['client', 'sales', 'internal'];
        if (!in_array($type, $validTypes, true)) {
            throw new \InvalidArgumentException('Invalid API key type');
        }

        $validScopes = ['verify', 'activate', 'create', 'revoke', 'read', 'admin'];
        foreach ($scopes as $scope) {
            if (!in_array($scope, $validScopes, true)) {
                throw new \InvalidArgumentException("Invalid scope: {$scope}");
            }
        }
    }
}
