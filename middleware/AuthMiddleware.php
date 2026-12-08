<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../helpers/Response.php';

/**
 * Authentication Middleware (HMAC-SHA256 JWT + Secure Session Support)
 */
class AuthMiddleware
{
    public static function startSecureSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax',
                'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
            ]);
            session_start();
        }
    }

    public static function generateJwt(array $user): string
    {
        $secret = (string) Config::get('JWT_SECRET', 'change_this_to_a_long_random_32_byte_secret_key');
        $expiry = (int) Config::get('JWT_EXPIRY_SECONDS', 86400);

        $header = self::base64UrlEncode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = self::base64UrlEncode(json_encode([
            'sub'   => (int) $user['id'],
            'name'  => (string) $user['name'],
            'email' => (string) $user['email'],
            'role'  => (string) $user['role'],
            'iat'   => time(),
            'exp'   => time() + $expiry,
        ]));

        $signature = self::base64UrlEncode(hash_hmac('sha256', "$header.$payload", $secret, true));
        return "$header.$payload.$signature";
    }

    public static function verifyJwt(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$headerB64, $payloadB64, $sigB64] = $parts;
        $secret = (string) Config::get('JWT_SECRET', 'change_this_to_a_long_random_32_byte_secret_key');
        $expectedSig = self::base64UrlEncode(hash_hmac('sha256', "$headerB64.$payloadB64", $secret, true));

        if (!hash_equals($expectedSig, $sigB64)) {
            return null;
        }

        $payloadJson = self::base64UrlDecode($payloadB64);
        $payload = json_decode($payloadJson, true);
        if (!is_array($payload) || !isset($payload['sub'], $payload['exp'])) {
            return null;
        }

        if ((int) $payload['exp'] < time()) {
            return null;
        }

        return [
            'id'        => (int) $payload['sub'],
            'name'      => (string) ($payload['name'] ?? ''),
            'email'     => (string) ($payload['email'] ?? ''),
            'role'      => (string) ($payload['role'] ?? 'Traveler'),
            'auth_type' => 'jwt',
        ];
    }

    /**
     * Returns authenticated user array or terminates with 401 JSON response.
     */
    public static function requireAuth(): array
    {
        $user = self::getCurrentUser();
        if ($user === null) {
            Response::error('Authentication required. Provide a valid Bearer token or log in.', 401);
        }
        return $user;
    }

    public static function getCurrentUser(): ?array
    {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if ($authHeader === '' && function_exists('getallheaders')) {
            $headers = getallheaders();
            $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        }

        if (preg_match('/^Bearer\s+(\S+)$/i', trim((string) $authHeader), $matches)) {
            return self::verifyJwt($matches[1]);
        }

        self::startSecureSession();
        if (!empty($_SESSION['user']) && is_array($_SESSION['user'])) {
            $sessionUser = $_SESSION['user'];
            $sessionUser['auth_type'] = 'session';
            return $sessionUser;
        }

        return null;
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return base64_decode(strtr($data, '-_', '+/')) ?: '';
    }
}
