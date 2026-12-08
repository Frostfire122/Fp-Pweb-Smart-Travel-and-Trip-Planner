<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../helpers/Validator.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../middleware/RateLimiter.php';
require_once __DIR__ . '/../middleware/CsrfMiddleware.php';

/**
 * Shared Authentication Controller (Register, Login, Logout, Profile)
 */
class AuthController
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    public function register(array $input): void
    {
        RateLimiter::enforce('auth_register', RateLimiter::getClientIp(), 10, 300);

        $name = Validator::sanitizeText($input['name'] ?? '', 100);
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $password = (string) ($input['password'] ?? '');

        $errors = [];
        if (mb_strlen($name) < 2) {
            $errors['name'] = 'Name must be at least 2 characters.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please provide a valid email address.';
        }
        if (strlen($password) < 8) {
            $errors['password'] = 'Password must be at least 8 characters.';
        }
        if (!empty($errors)) {
            Response::error('Validation failed.', 422, $errors);
        }

        if ($this->userModel->findByEmail($email) !== null) {
            Response::error('An account with this email already exists.', 409);
        }

        $userId = $this->userModel->create($name, $email, $password, 'Traveler');
        $user = $this->userModel->findById($userId);

        AuthMiddleware::startSecureSession();
        session_regenerate_id(true);
        $_SESSION['user'] = $user;

        Response::success([
            'user'       => $user,
            'token'      => AuthMiddleware::generateJwt($user),
            'csrf_token' => CsrfMiddleware::generateToken(),
        ], 'Registration successful.', 201);
    }

    public function login(array $input): void
    {
        RateLimiter::enforce('auth_login', RateLimiter::getClientIp(), 10, 300);

        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $password = (string) ($input['password'] ?? '');

        if ($email === '' || $password === '') {
            Response::error('Email and password are required.', 422);
        }

        $userRecord = $this->userModel->findByEmail($email);
        if ($userRecord === null || !password_verify($password, (string) $userRecord['password_hash'])) {
            Response::error('Invalid email or password.', 401);
        }

        $safeUser = [
            'id'    => (int) $userRecord['id'],
            'name'  => (string) $userRecord['name'],
            'email' => (string) $userRecord['email'],
            'role'  => (string) $userRecord['role'],
        ];

        AuthMiddleware::startSecureSession();
        session_regenerate_id(true);
        $_SESSION['user'] = $safeUser;

        Response::success([
            'user'       => $safeUser,
            'token'      => AuthMiddleware::generateJwt($safeUser),
            'csrf_token' => CsrfMiddleware::generateToken(),
        ], 'Login successful.');
    }

    public function logout(): void
    {
        AuthMiddleware::startSecureSession();
        $_SESSION = [];
        session_destroy();
        Response::success(null, 'Logged out successfully.');
    }

    public function me(): void
    {
        $user = AuthMiddleware::requireAuth();
        Response::success([
            'user'       => $user,
            'csrf_token' => CsrfMiddleware::generateToken(),
        ]);
    }
}
