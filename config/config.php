<?php
declare(strict_types=1);

/**
 * Application Configuration & .env Loader
 */
class Config
{
    private static bool $loaded = false;
    private static array $env = [];

    public static function load(?string $envPath = null): void
    {
        if (self::$loaded) {
            return;
        }

        $root = dirname(__DIR__);
        $file = $envPath ?? ($root . DIRECTORY_SEPARATOR . '.env');
        if (!is_file($file)) {
            $file = $root . DIRECTORY_SEPARATOR . '.env.example';
        }

        if (is_file($file)) {
            $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
                    continue;
                }
                [$key, $value] = explode('=', $trimmed, 2);
                $key = trim($key);
                $value = trim($value, " \t\n\r\0\x0B\"'");
                self::$env[$key] = $value;
            }
        }

        self::$loaded = true;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        self::load();
        if (array_key_exists($key, $_ENV)) {
            return $_ENV[$key];
        }
        $sysVal = getenv($key);
        if ($sysVal !== false) {
            return $sysVal;
        }
        return self::$env[$key] ?? $default;
    }

    public static function applySecurityHeaders(): void
    {
        if (headers_sent()) {
            return;
        }
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header("Content-Security-Policy: default-src 'self'; connect-src 'self'; img-src 'self' data: https://flagcdn.com https://upload.wikimedia.org; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline';");
    }
}
