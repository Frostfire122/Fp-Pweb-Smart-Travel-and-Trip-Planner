<?php
declare(strict_types=1);

// Serve static assets (CSS/JS/images) directly when using PHP's built-in server
if (PHP_SAPI === 'cli-server') {
    $reqPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
    $staticFile = __DIR__ . str_replace('/', DIRECTORY_SEPARATOR, $reqPath);
    if ($reqPath !== '/' && is_file($staticFile)) {
        return false;
    }
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../helpers/Validator.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../middleware/CsrfMiddleware.php';

Config::load();
Config::applySecurityHeaders();

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$uriPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
$path = rtrim($uriPath, '/') ?: '/';

// Dispatch REST API requests (/api/...)
if (str_starts_with($path, '/api/')) {
    try {
        require_once __DIR__ . '/../routes/api.php';
        dispatchApiRoute($method, $path);
    } catch (PDOException $e) {
        error_log('[DB Error] ' . $e->getMessage());
        Response::error('Database error occurred. Please check your database connection and schema.', 500);
    } catch (Throwable $e) {
        error_log('[Server Error] ' . $e->getMessage());
        Response::error('An unexpected server error occurred.', 500);
    }
}

// Dispatch Web Views
AuthMiddleware::startSecureSession();
$currentUser = AuthMiddleware::getCurrentUser();
$csrfToken = CsrfMiddleware::generateToken();

if ($path === '/') {
    if ($currentUser === null) {
        header('Location: /login');
        exit;
    }
    header('Location: /places');
    exit;
}

if ($path === '/login') {
    if ($currentUser !== null) {
        header('Location: /places');
        exit;
    }
    require __DIR__ . '/../views/auth/login.php';
    exit;
}

if ($path === '/register') {
    if ($currentUser !== null) {
        header('Location: /places');
        exit;
    }
    require __DIR__ . '/../views/auth/register.php';
    exit;
}

// Member 1 UI: My Trips & Itinerary Planner
if ($path === '/itinerary' || preg_match('#^/itinerary/(\d+)$#', $path, $tripRouteMatch)) {
    if ($currentUser === null) {
        header('Location: /login');
        exit;
    }
    $initialTripId = isset($tripRouteMatch[1]) ? (int) $tripRouteMatch[1] : (isset($_GET['trip_id']) ? (int) $_GET['trip_id'] : null);
    require __DIR__ . '/../views/itinerary/index.php';
    exit;
}

// Member 3 UI: Flight / Place Discovery & Reviews
if ($path === '/places') {
    if ($currentUser === null) {
        header('Location: /login');
        exit;
    }
    require __DIR__ . '/../views/places/index.php';
    exit;
}

http_response_code(404);
echo '404 - Page Not Found';
