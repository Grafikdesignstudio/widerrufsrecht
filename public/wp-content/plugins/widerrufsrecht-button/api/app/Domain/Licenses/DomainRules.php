<?php

declare(strict_types=1);

namespace Widerrufsrecht\Api\Domain\Licenses;

class DomainRules
{
    public function __construct(
        private bool $allowDevDomains,
        private array $devDomainPatterns
    ) {
    }

    public function normalizeHost(string $urlOrHost): string
    {
        // If it looks like a URL, parse it
        if (str_contains($urlOrHost, '://')) {
            $parsed = parse_url($urlOrHost);
            $host = $parsed['host'] ?? '';
        } else {
            $host = $urlOrHost;
        }

        // Remove port if present
        $host = explode(':', $host)[0];

        // Remove www prefix
        if (str_starts_with($host, 'www.')) {
            $host = substr($host, 4);
        }

        return strtolower(trim($host));
    }

    public function isDevDomain(string $host): bool
    {
        $host = $this->normalizeHost($host);

        // Empty or invalid host
        if (empty($host)) {
            return true;
        }

        foreach ($this->devDomainPatterns as $pattern) {
            $pattern = strtolower(trim($pattern));

            // Exact match
            if ($host === $pattern) {
                return true;
            }

            // Suffix match (e.g., .local, .test)
            if (str_starts_with($pattern, '.') && str_ends_with($host, $pattern)) {
                return true;
            }

            // Contains pattern (e.g., .staging., .dev.)
            if (str_ends_with($pattern, '.') && str_contains($host, $pattern)) {
                return true;
            }

            // IP address check
            if ('127.0.0.1' === $pattern || 'localhost' === $pattern) {
                if ($host === $pattern || filter_var($host, FILTER_VALIDATE_IP)) {
                    return true;
                }
            }
        }

        return false;
    }

    public function shouldCountDomain(string $host, bool $countDev): bool
    {
        if (!$this->allowDevDomains) {
            return true;
        }

        if (!$countDev && $this->isDevDomain($host)) {
            return false;
        }

        return true;
    }

    public function isValidDomain(string $host): bool
    {
        $host = $this->normalizeHost($host);

        if (empty($host)) {
            return false;
        }

        // Allow IP addresses
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return true;
        }

        // Basic domain validation
        return (bool) filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME);
    }

    public function getPlanLimits(): array
    {
        return [
            'single'    => 1,
            'five'      => 5,
            'unlimited' => -1, // -1 means unlimited
            'developer' => -1,
        ];
    }

    public function getDomainLimit(string $plan): int
    {
        $limits = $this->getPlanLimits();

        return $limits[$plan] ?? 0;
    }

    public function canActivateDomain(string $plan, int $currentCount): bool
    {
        $limit = $this->getDomainLimit($plan);

        // Unlimited plans
        if (-1 === $limit) {
            return true;
        }

        return $currentCount < $limit;
    }
}
