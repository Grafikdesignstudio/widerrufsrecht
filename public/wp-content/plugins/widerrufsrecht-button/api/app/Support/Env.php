<?php

declare(strict_types=1);

namespace Widerrufsrecht\Api\Support;

use Dotenv\Dotenv;

class Env
{
    private static bool $loaded = false;

    public static function load(string $path): void
    {
        if (self::$loaded) {
            return;
        }

        $dotenv = Dotenv::createImmutable($path);
        $dotenv->load();
        self::$loaded = true;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_ENV[$key] ?? getenv($key) ?: $default;
    }

    public static function getString(string $key, string $default = ''): string
    {
        return (string) self::get($key, $default);
    }

    public static function getInt(string $key, int $default = 0): int
    {
        return (int) self::get($key, $default);
    }

    public static function getBool(string $key, bool $default = false): bool
    {
        $value = self::get($key, $default);

        if (is_bool($value)) {
            return $value;
        }

        if (is_string($value)) {
            return in_array(strtolower($value), ['true', '1', 'yes', 'on'], true);
        }

        return (bool) $value;
    }

    public static function getArray(string $key, array $default = []): array
    {
        $value = self::get($key);

        if (null === $value) {
            return $default;
        }

        if (is_string($value)) {
            return array_filter(array_map('trim', explode(',', $value)));
        }

        return (array) $value;
    }

    public static function required(string $key): mixed
    {
        $value = self::get($key);

        if (null === $value || '' === $value) {
            throw new \InvalidArgumentException(sprintf('Environment variable "%s" is required but not set', $key));
        }

        return $value;
    }

    public static function isDevelopment(): bool
    {
        return 'local' === self::getString('APP_ENV', 'production');
    }

    public static function isProduction(): bool
    {
        return 'production' === self::getString('APP_ENV', 'production');
    }
}
