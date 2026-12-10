<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/Response.php';

/**
 * Sliding-Window File Rate Limiter (Security Hardening against API spam/brute force)
 */
class RateLimiter
{
    public static function enforce(string $bucket, string $identifier, int $maxRequests, int $windowSeconds): void
    {
        $storageDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'rate_limits';
        if (!is_dir($storageDir)) {
            @mkdir($storageDir, 0755, true);
        }

        $safeKey = hash('sha256', $bucket . ':' . $identifier);
        $filePath = $storageDir . DIRECTORY_SEPARATOR . $safeKey . '.json';
        $now = time();
        $windowStart = $now - $windowSeconds;

        $timestamps = [];
        if (is_file($filePath)) {
            $raw = @file_get_contents($filePath);
            $decoded = $raw ? json_decode($raw, true) : [];
            if (is_array($decoded)) {
                foreach ($decoded as $ts) {
                    if (is_int($ts) && $ts > $windowStart) {
                        $timestamps[] = $ts;
                    }
                }
            }
        }

        $remaining = max(0, $maxRequests - count($timestamps));
        if (!headers_sent()) {
            header('X-RateLimit-Limit: ' . $maxRequests);
            header('X-RateLimit-Remaining: ' . max(0, $remaining - 1));
        }

        if (count($timestamps) >= $maxRequests) {
            $retryAfter = ($timestamps[0] + $windowSeconds) - $now;
            if (!headers_sent()) {
                header('Retry-After: ' . max(1, $retryAfter));
            }
            Response::error(
                sprintf('Too many requests. Please wait %d seconds before trying again.', max(1, $retryAfter)),
                429
            );
        }

        $timestamps[] = $now;
        @file_put_contents($filePath, json_encode($timestamps), LOCK_EX);
    }

    public static function getClientIp(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
    }
}
