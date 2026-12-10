<?php
declare(strict_types=1);

require_once __DIR__ . '/AuthMiddleware.php';
require_once __DIR__ . '/../helpers/Response.php';

/**
 * CSRF Protection Middleware for Session-Authenticated Browser Requests
 * (Stateless Bearer JWT requests are exempt from cookie-based CSRF; session requests require X-CSRF-Token or _csrf_token)
 */
class CsrfMiddleware
{
    public static function generateToken(): string
    {
        AuthMiddleware::startSecureSession();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['csrf_token'];
    }

    public static function verifyForSessionAuth(array $user, array $body = []): void
    {
        if (($user['auth_type'] ?? '') !== 'session') {
            return;
        }

        AuthMiddleware::startSecureSession();
        $expected = (string) ($_SESSION['csrf_token'] ?? '');
        $provided = (string) (
            $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? $body['_csrf_token']
            ?? $_POST['_csrf_token']
            ?? ''
        );

        if ($expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
            Response::error('Invalid or missing CSRF token.', 403);
        }
    }
}
