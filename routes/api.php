<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/ItineraryController.php';
require_once __DIR__ . '/../controllers/PlaceReviewController.php';

/**
 * Central API Router (`/api/...`)
 */
function dispatchApiRoute(string $method, string $path): void
{
    $rawBody = file_get_contents('php://input') ?: '';
    $jsonBody = json_decode($rawBody, true);
    $input = is_array($jsonBody) ? $jsonBody : $_POST;

    // ------------------------------------------------------------------------
    // 1. SHARED FOUNDATION: Authentication Endpoints
    // ------------------------------------------------------------------------
    if ($path === '/api/auth/register' && $method === 'POST') {
        (new AuthController())->register($input);
    }
    if ($path === '/api/auth/login' && $method === 'POST') {
        (new AuthController())->login($input);
    }
    if ($path === '/api/auth/logout' && $method === 'POST') {
        (new AuthController())->logout();
    }
    if ($path === '/api/auth/me' && $method === 'GET') {
        (new AuthController())->me();
    }

    // ------------------------------------------------------------------------
    // 2. MEMBER 1 (Issue #1): Itinerary & Destination Endpoints
    // ------------------------------------------------------------------------
    $itineraryController = new ItineraryController();

    if ($path === '/api/trips' && $method === 'GET') {
        $itineraryController->listTrips($_GET);
    }
    if ($path === '/api/trips' && $method === 'POST') {
        $itineraryController->createTrip($input);
    }
    if (preg_match('#^/api/trips/(\d+)$#', $path, $m)) {
        $tripId = (int) $m[1];
        if ($method === 'GET') {
            $itineraryController->showTrip($tripId);
        }
        if ($method === 'PUT' || $method === 'PATCH') {
            $itineraryController->updateTrip($tripId, $input);
        }
        if ($method === 'DELETE') {
            $itineraryController->deleteTrip($tripId, $input);
        }
    }
    if (preg_match('#^/api/trips/(\d+)/weather$#', $path, $m) && $method === 'GET') {
        $itineraryController->weather((int) $m[1]);
    }
    if (preg_match('#^/api/trips/(\d+)/itinerary$#', $path, $m)) {
        $tripId = (int) $m[1];
        if ($method === 'GET') {
            $itineraryController->listItinerary($tripId, $_GET);
        }
        if ($method === 'POST') {
            $itineraryController->createItineraryItem($tripId, $input);
        }
    }
    if (preg_match('#^/api/trips/(\d+)/itinerary/(\d+)$#', $path, $m)) {
        $tripId = (int) $m[1];
        $itemId = (int) $m[2];
        if ($method === 'PUT' || $method === 'PATCH') {
            $itineraryController->updateItineraryItem($itemId, $input, $tripId);
        }
        if ($method === 'DELETE') {
            $itineraryController->deleteItineraryItem($itemId, $input, $tripId);
        }
    }
    if (preg_match('#^/api/itinerary/(\d+)$#', $path, $m)) {
        $itemId = (int) $m[1];
        if ($method === 'PUT' || $method === 'PATCH') {
            $itineraryController->updateItineraryItem($itemId, $input);
        }
        if ($method === 'DELETE') {
            $itineraryController->deleteItineraryItem($itemId, $input);
        }
    }

    // ------------------------------------------------------------------------
    // 3. MEMBER 2 (Teammate 2): Expense & Currency Tracker Endpoints
    //    e.g. GET/POST /api/expenses
    // ------------------------------------------------------------------------

    // ------------------------------------------------------------------------
    // 4. MEMBER 3 (Issue #3): Flight/Place Discovery & Reviews Endpoints
    // ------------------------------------------------------------------------
    $placeController = new PlaceReviewController();

    // External API Discovery & Country Profile
    if ($path === '/api/places/discover' && $method === 'GET') {
        $placeController->discover($_GET);
    }
    if (preg_match('#^/api/places/country/([A-Za-z]{2})$#', $path, $m) && $method === 'GET') {
        $placeController->countryInfo($m[1]);
    }

    // Reviews Submission Endpoint (explicitly requested in Issue #3: POST /api/places/review)
    if ($path === '/api/places/review' && $method === 'POST') {
        $placeController->createReview($input);
    }
    if (preg_match('#^/api/places/(\d+)/reviews$#', $path, $m) && $method === 'POST') {
        $placeController->createReview($input, (int) $m[1]);
    }

    // Saved Places CRUD
    if ($path === '/api/places' && $method === 'GET') {
        $placeController->listPlaces($_GET);
    }
    if ($path === '/api/places' && $method === 'POST') {
        $placeController->createPlace($input);
    }
    if (preg_match('#^/api/places/(\d+)$#', $path, $m)) {
        $placeId = (int) $m[1];
        if ($method === 'GET') {
            $placeController->showPlace($placeId);
        }
        if ($method === 'PUT' || $method === 'PATCH') {
            $placeController->updatePlace($placeId, $input);
        }
        if ($method === 'DELETE') {
            $placeController->deletePlace($placeId, $input);
        }
    }

    // Reviews Read / Update / Delete
    if ($path === '/api/reviews' && $method === 'GET') {
        $placeController->listReviews($_GET);
    }
    if (preg_match('#^/api/reviews/(\d+)$#', $path, $m)) {
        $reviewId = (int) $m[1];
        if ($method === 'PUT' || $method === 'PATCH') {
            $placeController->updateReview($reviewId, $input);
        }
        if ($method === 'DELETE') {
            $placeController->deleteReview($reviewId, $input);
        }
    }

    Response::error('API endpoint not found: ' . $method . ' ' . $path, 404);
}
