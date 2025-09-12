<?php

declare(strict_types=1);

namespace Widerrufsrecht\Api\Domain\Licenses;

use Doctrine\DBAL\Connection;

class KeyGenerator
{
    private const CHARS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    private const KEY_LENGTH = 16; // XXXX-XXXX-XXXX-XXXX = 16 chars without dashes
    private const MAX_ATTEMPTS = 100;

    public function __construct(
        private Connection $db
    ) {
    }

    public function generate(): string
    {
        $attempts = 0;

        do {
            $key = $this->generateRandomKey();
            $attempts++;

            if ($attempts >= self::MAX_ATTEMPTS) {
                throw new \RuntimeException('Failed to generate unique license key after ' . self::MAX_ATTEMPTS . ' attempts');
            }
        } while ($this->keyExists($key));

        return $key;
    }

    public function isValidFormat(string $key): bool
    {
        // Remove dashes and check format
        $normalized = str_replace('-', '', strtoupper($key));

        if (self::KEY_LENGTH !== strlen($normalized)) {
            return false;
        }

        // Check if all characters are valid
        for ($i = 0; $i < self::KEY_LENGTH; $i++) {
            if (false === strpos(self::CHARS, $normalized[$i])) {
                return false;
            }
        }

        return true;
    }

    public function normalizeKey(string $key): string
    {
        $normalized = str_replace('-', '', strtoupper($key));

        if (!$this->isValidFormat($key)) {
            throw new \InvalidArgumentException('Invalid license key format');
        }

        return substr($normalized, 0, 4) . '-' .
               substr($normalized, 4, 4) . '-' .
               substr($normalized, 8, 4) . '-' .
               substr($normalized, 12, 4);
    }

    private function generateRandomKey(): string
    {
        $key = '';
        $charsLength = strlen(self::CHARS);

        for ($i = 0; $i < self::KEY_LENGTH; $i++) {
            $key .= self::CHARS[random_int(0, $charsLength - 1)];
        }

        // Format as XXXX-XXXX-XXXX-XXXX
        return substr($key, 0, 4) . '-' .
               substr($key, 4, 4) . '-' .
               substr($key, 8, 4) . '-' .
               substr($key, 12, 4);
    }

    private function keyExists(string $key): bool
    {
        try {
            $count = $this->db->fetchOne(
                'SELECT COUNT(*) FROM licenses WHERE `key` = ?',
                [$key]
            );

            return $count > 0;
        } catch (\Exception) {
            // On DB error, assume key exists to be safe
            return true;
        }
    }
}
