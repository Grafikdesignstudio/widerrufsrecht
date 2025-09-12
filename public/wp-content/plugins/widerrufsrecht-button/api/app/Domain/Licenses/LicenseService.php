<?php

declare(strict_types=1);

namespace Widerrufsrecht\Api\Domain\Licenses;

use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Widerrufsrecht\Api\Support\Clock;

class LicenseService
{
    public function __construct(
        private Connection $db,
        private KeyGenerator $keyGenerator,
        private DomainRules $domainRules,
        private LoggerInterface $logger
    ) {
    }

    public function createLicense(array $data): array
    {
        $this->validateCreateData($data);

        $key = $this->keyGenerator->generate();
        $now = Clock::now();
        $expiresAt = Clock::addMonths($now, $data['duration_months']);
        $portalToken = bin2hex(random_bytes(32));

        $licenseData = [
            'key'             => $key,
            'plan'            => $data['plan'],
            'customer_email'  => $data['customer_email'],
            'duration_months' => $data['duration_months'],
            'auto_renew'      => $data['auto_renew'] ? 1 : 0,
            'status'          => 'active',
            'portal_token'    => $portalToken,
            'expires_at'      => $expiresAt->format('Y-m-d H:i:s'),
            'order_id'        => $data['order_id'] ?? null,
            'item_id'         => $data['item_id'] ?? null,
            'sku'             => $data['sku'] ?? null,
            'created_at'      => $now->format('Y-m-d H:i:s'),
            'updated_at'      => $now->format('Y-m-d H:i:s'),
        ];

        try {
            $this->db->insert('licenses', $licenseData);

            $this->logger->info('License created', [
                'license_key'    => substr($key, 0, 4) . '-****-****-' . substr($key, -4),
                'plan'           => $data['plan'],
                'customer_email' => $data['customer_email'],
                'order_id'       => $data['order_id'] ?? null,
            ]);

            return [
                'license_key' => $key,
                'expiry'      => $expiresAt->format('c'),
                'portal_url'  => $this->generatePortalUrl($key, $portalToken),
                'status'      => 'active',
                'plan'        => $data['plan'],
            ];
        } catch (\Exception $e) {
            $this->logger->error('Failed to create license', [
                'error' => $e->getMessage(),
                'data'  => array_merge($data, ['key' => substr($key, 0, 8) . '...']),
            ]);
            throw new \RuntimeException('Failed to create license: ' . $e->getMessage());
        }
    }

    public function revokeLicense(string $licenseKey, string $reason = 'manual'): array
    {
        $key = $this->keyGenerator->normalizeKey($licenseKey);
        $now = Clock::now();

        try {
            $affected = $this->db->executeStatement(
                'UPDATE licenses SET status = ?, updated_at = ? WHERE `key` = ? AND status != ?',
                ['revoked', $now->format('Y-m-d H:i:s'), $key, 'revoked']
            );

            if (0 === $affected) {
                throw new \RuntimeException('License not found or already revoked');
            }

            $this->logger->info('License revoked', [
                'license_key' => substr($key, 0, 4) . '-****-****-' . substr($key, -4),
                'reason'      => $reason,
            ]);

            return ['status' => 'revoked'];
        } catch (\Exception $e) {
            $this->logger->error('Failed to revoke license', [
                'license_key' => substr($key, 0, 4) . '-****-****-' . substr($key, -4),
                'reason'      => $reason,
                'error'       => $e->getMessage(),
            ]);
            throw new \RuntimeException('Failed to revoke license: ' . $e->getMessage());
        }
    }

    public function verify(string $licenseKey, string $domain = '', bool $countDev = true): array
    {
        $key = $this->keyGenerator->normalizeKey($licenseKey);

        if (!empty($domain)) {
            $domain = $this->domainRules->normalizeHost($domain);
            if (!$this->domainRules->isValidDomain($domain)) {
                return [
                    'valid'   => false,
                    'status'  => 'invalid_domain',
                    'message' => 'Invalid domain format',
                ];
            }
        }

        try {
            $license = $this->db->fetchAssociative(
                'SELECT * FROM licenses WHERE `key` = ?',
                [$key]
            );

            if (!$license) {
                return [
                    'valid'   => false,
                    'status'  => 'not_found',
                    'message' => 'License key not found',
                ];
            }

            // Check if expired
            $expiresAt = Clock::parse($license['expires_at']);
            if (Clock::isExpired($expiresAt)) {
                return [
                    'valid'   => false,
                    'status'  => 'expired',
                    'message' => 'License has expired',
                    'expiry'  => $expiresAt->format('c'),
                ];
            }

            // Check if revoked
            if ('revoked' === $license['status']) {
                return [
                    'valid'   => false,
                    'status'  => 'revoked',
                    'message' => 'License has been revoked',
                ];
            }

            // Get domain count
            $domainCount = $this->getActiveDomainCount($key, $countDev);
            $domainLimit = $this->domainRules->getDomainLimit($license['plan']);

            return [
                'valid'           => true,
                'status'          => $license['status'],
                'plan'            => $license['plan'],
                'domains_used'    => $domainCount,
                'domains_allowed' => -1 === $domainLimit ? 'unlimited' : $domainLimit,
                'expiry'          => $expiresAt->format('c'),
                'auto_renew'      => (bool) $license['auto_renew'],
            ];
        } catch (\Exception $e) {
            $this->logger->error('License verification failed', [
                'license_key' => substr($key, 0, 4) . '-****-****-' . substr($key, -4),
                'domain'      => $domain,
                'error'       => $e->getMessage(),
            ]);

            return [
                'valid'   => false,
                'status'  => 'error',
                'message' => 'Verification failed due to server error',
            ];
        }
    }

    public function activateDomain(string $licenseKey, string $domain): array
    {
        $key = $this->keyGenerator->normalizeKey($licenseKey);
        $domain = $this->domainRules->normalizeHost($domain);

        if (!$this->domainRules->isValidDomain($domain)) {
            throw new \InvalidArgumentException('Invalid domain format');
        }

        // First verify the license
        $verification = $this->verify($key, $domain, true);
        if (!$verification['valid']) {
            return $verification;
        }

        try {
            // Check if domain is already activated
            $existing = $this->db->fetchAssociative(
                'SELECT * FROM license_activations WHERE license_key = ? AND domain = ?',
                [$key, $domain]
            );

            if ($existing) {
                return [
                    'activated'    => true,
                    'message'      => 'Domain already activated',
                    'domains_used' => $verification['domains_used'],
                    'expiry'       => $verification['expiry'],
                ];
            }

            // Check if we can activate more domains
            $shouldCount = $this->domainRules->shouldCountDomain($domain, true);
            if ($shouldCount && !$this->domainRules->canActivateDomain($verification['plan'], $verification['domains_used'])) {
                return [
                    'activated'       => false,
                    'status'          => 'domain_limit_exceeded',
                    'message'         => 'Domain activation limit exceeded for this plan',
                    'domains_used'    => $verification['domains_used'],
                    'domains_allowed' => $verification['domains_allowed'],
                ];
            }

            // Activate domain
            $now = Clock::now();
            $this->db->insert('license_activations', [
                'license_key' => $key,
                'domain'      => $domain,
                'user_agent'  => $_SERVER['HTTP_USER_AGENT'] ?? null,
                'ip'          => $_SERVER['REMOTE_ADDR'] ?? null,
                'created_at'  => $now->format('Y-m-d H:i:s'),
            ]);

            $newDomainCount = $this->getActiveDomainCount($key, true);

            $this->logger->info('Domain activated', [
                'license_key'  => substr($key, 0, 4) . '-****-****-' . substr($key, -4),
                'domain'       => $domain,
                'plan'         => $verification['plan'],
                'domains_used' => $newDomainCount,
            ]);

            return [
                'activated'    => true,
                'domains_used' => $newDomainCount,
                'expiry'       => $verification['expiry'],
            ];
        } catch (\Exception $e) {
            $this->logger->error('Domain activation failed', [
                'license_key' => substr($key, 0, 4) . '-****-****-' . substr($key, -4),
                'domain'      => $domain,
                'error'       => $e->getMessage(),
            ]);
            throw new \RuntimeException('Failed to activate domain: ' . $e->getMessage());
        }
    }

    public function getLicense(string $licenseKey): ?array
    {
        $key = $this->keyGenerator->normalizeKey($licenseKey);

        try {
            $license = $this->db->fetchAssociative(
                'SELECT * FROM licenses WHERE `key` = ?',
                [$key]
            );

            if (!$license) {
                return null;
            }

            // Get activations
            $activations = $this->db->fetchAllAssociative(
                'SELECT domain, created_at FROM license_activations WHERE license_key = ? ORDER BY created_at DESC',
                [$key]
            );

            return [
                'key'            => substr($key, 0, 4) . '-****-****-' . substr($key, -4),
                'plan'           => $license['plan'],
                'status'         => $license['status'],
                'customer_email' => $license['customer_email'],
                'expires_at'     => $license['expires_at'],
                'auto_renew'     => (bool) $license['auto_renew'],
                'order_id'       => $license['order_id'],
                'sku'            => $license['sku'],
                'created_at'     => $license['created_at'],
                'activations'    => $activations,
            ];
        } catch (\Exception $e) {
            $this->logger->error('Failed to get license', [
                'license_key' => substr($key, 0, 4) . '-****-****-' . substr($key, -4),
                'error'       => $e->getMessage(),
            ]);
            throw new \RuntimeException('Failed to get license: ' . $e->getMessage());
        }
    }

    private function getActiveDomainCount(string $licenseKey, bool $countDev): int
    {
        try {
            $activations = $this->db->fetchAllAssociative(
                'SELECT domain FROM license_activations WHERE license_key = ?',
                [$licenseKey]
            );

            if (!$countDev) {
                $activations = array_filter($activations, function ($activation) {
                    return $this->domainRules->shouldCountDomain($activation['domain'], false);
                });
            }

            return count($activations);
        } catch (\Exception) {
            return 0;
        }
    }

    private function generatePortalUrl(string $licenseKey, string $portalToken): string
    {
        $baseUrl = rtrim(\Widerrufsrecht\Api\Support\Env::getString('APP_URL'), '/');

        return "{$baseUrl}/portal/{$licenseKey}/{$portalToken}";
    }

    private function validateCreateData(array $data): void
    {
        $required = ['plan', 'customer_email', 'duration_months'];

        foreach ($required as $field) {
            if (!isset($data[$field]) || '' === $data[$field]) {
                throw new \InvalidArgumentException("Field '{$field}' is required");
            }
        }

        $validPlans = ['single', 'five', 'unlimited', 'developer'];
        if (!in_array($data['plan'], $validPlans, true)) {
            throw new \InvalidArgumentException('Invalid plan type');
        }

        if (!filter_var($data['customer_email'], FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Invalid email address');
        }

        if (!is_int($data['duration_months']) || $data['duration_months'] < 1) {
            throw new \InvalidArgumentException('Duration must be at least 1 month');
        }
    }
}
