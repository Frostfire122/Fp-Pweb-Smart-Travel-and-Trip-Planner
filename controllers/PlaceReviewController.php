<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/SavedPlace.php';
require_once __DIR__ . '/../models/Review.php';
require_once __DIR__ . '/../services/PlacesService.php';
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../helpers/Validator.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../middleware/RoleMiddleware.php';
require_once __DIR__ . '/../middleware/RateLimiter.php';
require_once __DIR__ . '/../middleware/CsrfMiddleware.php';

/**
 * Member 3 Module (Issue #3): Flight/Place Discovery & Reviews Controller
 * - Applies relational CRUD on `saved_places` <-> `reviews`
 * - Reads External API via `PlacesService` (Geoapify / Nominatim + REST Countries)
 * - Provides Secure REST API (JWT / Session Auth + Ownership/Admin RBAC)
 * - Applies Security Hardening (Prepared statements, XSS sanitization, CSRF check, Rate limiting)
 */
class PlaceReviewController
{
    private SavedPlace $placeModel;
    private Review $reviewModel;
    private PlacesService $placesService;

    public function __construct()
    {
        $this->placeModel    = new SavedPlace();
        $this->reviewModel   = new Review();
        $this->placesService = new PlacesService();
    }

    /**
     * GET /api/places/discover?q=...&limit=6
     * Search external destinations, airports, landmarks, and country facts.
     */
    public function discover(array $queryParams): void
    {
        $user = AuthMiddleware::requireAuth();
        RateLimiter::enforce('places_discover', 'user_' . $user['id'], 20, 60);

        $query = Validator::sanitizeText($queryParams['q'] ?? '', 120);
        if (mb_strlen($query) < 2) {
            Response::error('Search query "q" must be at least 2 characters.', 422);
        }

        $limit = Validator::validateIntRange($queryParams['limit'] ?? 6, 1, 10) ?? 6;
        $results = $this->placesService->searchPlaces($query, $limit);

        Response::success([
            'query'   => $query,
            'count'   => count($results),
            'results' => $results,
        ], 'External places retrieved successfully.');
    }

    /**
     * GET /api/places/country/{code}
     * Fetch country profile from external REST Countries API.
     */
    public function countryInfo(string $code): void
    {
        $user = AuthMiddleware::requireAuth();
        RateLimiter::enforce('country_info', 'user_' . $user['id'], 30, 60);

        $cleanCode = Validator::sanitizeText($code, 2);
        $info = $this->placesService->getCountryByCode($cleanCode);
        if ($info === null) {
            Response::error('Country information not found for code: ' . strtoupper($cleanCode), 404);
        }

        Response::success($info, 'Country details retrieved.');
    }

    /**
     * GET /api/places
     * List saved places (optional filters: ?mine=1, ?country=ID).
     */
    public function listPlaces(array $queryParams): void
    {
        $user = AuthMiddleware::requireAuth();

        $mineOnly = isset($queryParams['mine']) && in_array((string) $queryParams['mine'], ['1', 'true'], true);
        $filterUserId = $mineOnly ? (int) $user['id'] : null;

        $countryCode = null;
        if (!empty($queryParams['country'])) {
            $candidate = strtoupper(Validator::sanitizeText($queryParams['country'], 2));
            if (preg_match('/^[A-Z]{2}$/', $candidate)) {
                $countryCode = $candidate;
            }
        }

        $places = $this->placeModel->getAll($filterUserId, $countryCode);
        Response::success($places, 'Saved places retrieved.');
    }

    /**
     * GET /api/places/{id}
     * View a single saved place along with all relational reviews.
     */
    public function showPlace(int $id): void
    {
        AuthMiddleware::requireAuth();

        $place = $this->placeModel->findById($id);
        if ($place === null) {
            Response::error('Saved place not found.', 404);
        }

        $reviews = $this->reviewModel->getByPlaceId($id);
        $place['reviews'] = $reviews;

        Response::success($place, 'Saved place details retrieved.');
    }

    /**
     * POST /api/places
     * Save a discovered place to the relational database.
     */
    public function createPlace(array $input): void
    {
        $user = AuthMiddleware::requireAuth();
        CsrfMiddleware::verifyForSessionAuth($user, $input);
        RateLimiter::enforce('places_write', 'user_' . $user['id'], 15, 60);

        $name        = Validator::sanitizeText($input['name'] ?? '', 150);
        $category    = Validator::sanitizeText($input['category'] ?? 'destination', 80) ?: 'destination';
        $countryName = Validator::sanitizeText($input['country_name'] ?? '', 100);
        $countryCode = strtoupper(Validator::sanitizeText($input['country_code'] ?? '', 2));
        $city        = Validator::sanitizeText($input['city'] ?? '', 100);
        $address     = Validator::sanitizeText($input['address'] ?? '', 255);
        $externalId  = Validator::sanitizeText($input['external_place_id'] ?? '', 120);
        $currency    = strtoupper(Validator::sanitizeText($input['currency_code'] ?? '', 10));
        $notes       = Validator::sanitizeText($input['travel_notes'] ?? '', 1000);

        $lat = Validator::validateCoordinate($input['latitude'] ?? null, -90.0, 90.0);
        $lon = Validator::validateCoordinate($input['longitude'] ?? null, -180.0, 180.0);

        $errors = [];
        if (mb_strlen($name) < 2) {
            $errors['name'] = 'Place name is required (min 2 characters).';
        }
        if (mb_strlen($countryName) < 2) {
            $errors['country_name'] = 'Country name is required.';
        }
        if ($countryCode !== '' && !preg_match('/^[A-Z]{2}$/', $countryCode)) {
            $errors['country_code'] = 'Country code must be a 2-letter ISO code (e.g., ID, JP).';
        }
        if (($input['latitude'] ?? '') !== '' && $lat === null) {
            $errors['latitude'] = 'Latitude must be between -90 and 90.';
        }
        if (($input['longitude'] ?? '') !== '' && $lon === null) {
            $errors['longitude'] = 'Longitude must be between -180 and 180.';
        }
        if (!empty($errors)) {
            Response::error('Validation failed.', 422, $errors);
        }

        $placeId = $this->placeModel->create([
            'user_id'           => (int) $user['id'],
            'external_place_id' => $externalId ?: null,
            'name'              => $name,
            'category'          => $category,
            'country_name'      => $countryName,
            'country_code'      => $countryCode ?: null,
            'city'              => $city ?: null,
            'address'           => $address ?: null,
            'latitude'          => $lat,
            'longitude'         => $lon,
            'currency_code'     => $currency ?: null,
            'travel_notes'      => $notes ?: null,
        ]);

        $created = $this->placeModel->findById($placeId);
        Response::success($created, 'Place saved successfully.', 201);
    }

    /**
     * PUT /api/places/{id}
     * Update a saved place (Owner or Admin only).
     */
    public function updatePlace(int $id, array $input): void
    {
        $user = AuthMiddleware::requireAuth();
        CsrfMiddleware::verifyForSessionAuth($user, $input);

        $existing = $this->placeModel->findById($id);
        if ($existing === null) {
            Response::error('Saved place not found.', 404);
        }

        RoleMiddleware::requireOwnershipOrAdmin($user, (int) $existing['user_id']);

        $name     = Validator::sanitizeText($input['name'] ?? $existing['name'], 150);
        $category = Validator::sanitizeText($input['category'] ?? $existing['category'], 80) ?: 'destination';
        $city     = Validator::sanitizeText($input['city'] ?? ($existing['city'] ?? ''), 100);
        $address  = Validator::sanitizeText($input['address'] ?? ($existing['address'] ?? ''), 255);
        $notes    = Validator::sanitizeText($input['travel_notes'] ?? ($existing['travel_notes'] ?? ''), 1000);

        if (mb_strlen($name) < 2) {
            Response::error('Validation failed.', 422, ['name' => 'Place name must be at least 2 characters.']);
        }

        $this->placeModel->update($id, [
            'name'         => $name,
            'category'     => $category,
            'city'         => $city ?: null,
            'address'      => $address ?: null,
            'travel_notes' => $notes ?: null,
        ]);

        $updated = $this->placeModel->findById($id);
        Response::success($updated, 'Saved place updated successfully.');
    }

    /**
     * DELETE /api/places/{id}
     * Delete a saved place and its cascaded reviews (Owner or Admin only).
     */
    public function deletePlace(int $id, array $input = []): void
    {
        $user = AuthMiddleware::requireAuth();
        CsrfMiddleware::verifyForSessionAuth($user, $input);

        $existing = $this->placeModel->findById($id);
        if ($existing === null) {
            Response::error('Saved place not found.', 404);
        }

        RoleMiddleware::requireOwnershipOrAdmin($user, (int) $existing['user_id']);

        $this->placeModel->delete($id);
        Response::success(['deleted_id' => $id], 'Saved place deleted successfully.');
    }

    /**
     * GET /api/reviews?place_id={id}
     * List reviews (for a specific saved place or recent reviews overall).
     */
    public function listReviews(array $queryParams): void
    {
        AuthMiddleware::requireAuth();

        if (!empty($queryParams['place_id'])) {
            $placeId = Validator::validateIntRange($queryParams['place_id'], 1, PHP_INT_MAX);
            if ($placeId === null) {
                Response::error('Invalid place_id parameter.', 422);
            }
            $reviews = $this->reviewModel->getByPlaceId($placeId);
            Response::success($reviews, 'Place reviews retrieved.');
        }

        $reviews = $this->reviewModel->getRecent(25);
        Response::success($reviews, 'Recent reviews retrieved.');
    }

    /**
     * POST /api/places/review (and POST /api/places/{id}/reviews)
     * Submit a sanitized, rate-limited review on a saved place.
     */
    public function createReview(array $input, ?int $routePlaceId = null): void
    {
        $user = AuthMiddleware::requireAuth();
        CsrfMiddleware::verifyForSessionAuth($user, $input);

        // Strict rate limiting on review submissions (max 5 reviews per minute per user)
        RateLimiter::enforce('reviews_submit', 'user_' . $user['id'], 5, 60);

        $rawPlaceId = $routePlaceId ?? ($input['saved_place_id'] ?? null);
        $placeId    = Validator::validateIntRange($rawPlaceId, 1, PHP_INT_MAX);
        $rating     = Validator::validateIntRange($input['rating'] ?? null, 1, 5);
        $title      = Validator::sanitizeText($input['title'] ?? '', 120);
        $comment    = Validator::sanitizeText($input['comment'] ?? '', 2000);
        $visitRaw   = isset($input['visit_date']) ? trim((string) $input['visit_date']) : '';
        $visitDate  = ($visitRaw !== '') ? Validator::validateDate($visitRaw) : null;

        $errors = [];
        if ($placeId === null) {
            $errors['saved_place_id'] = 'A valid saved_place_id is required.';
        }
        if ($rating === null) {
            $errors['rating'] = 'Rating must be an integer between 1 and 5.';
        }
        if (mb_strlen($title) < 3) {
            $errors['title'] = 'Review title must be at least 3 characters.';
        }
        if (mb_strlen($comment) < 5) {
            $errors['comment'] = 'Review comment must be at least 5 characters.';
        }
        if ($visitRaw !== '' && $visitDate === null) {
            $errors['visit_date'] = 'Visit date must be in YYYY-MM-DD format.';
        }
        if (!empty($errors)) {
            Response::error('Validation failed.', 422, $errors);
        }

        $place = $this->placeModel->findById($placeId);
        if ($place === null) {
            Response::error('Cannot review: saved place not found.', 404);
        }

        $reviewId = $this->reviewModel->create([
            'saved_place_id' => $placeId,
            'user_id'        => (int) $user['id'],
            'rating'         => $rating,
            'title'          => $title,
            'comment'        => $comment,
            'visit_date'     => $visitDate,
        ]);

        $created = $this->reviewModel->findById($reviewId);
        Response::success($created, 'Review submitted successfully.', 201);
    }

    /**
     * PUT /api/reviews/{id}
     * Update an existing review (Owner or Admin only).
     */
    public function updateReview(int $id, array $input): void
    {
        $user = AuthMiddleware::requireAuth();
        CsrfMiddleware::verifyForSessionAuth($user, $input);

        $existing = $this->reviewModel->findById($id);
        if ($existing === null) {
            Response::error('Review not found.', 404);
        }

        RoleMiddleware::requireOwnershipOrAdmin($user, (int) $existing['user_id']);

        $rating    = Validator::validateIntRange($input['rating'] ?? $existing['rating'], 1, 5);
        $title     = Validator::sanitizeText($input['title'] ?? $existing['title'], 120);
        $comment   = Validator::sanitizeText($input['comment'] ?? $existing['comment'], 2000);
        $visitRaw  = array_key_exists('visit_date', $input)
            ? trim((string) ($input['visit_date'] ?? ''))
            : (string) ($existing['visit_date'] ?? '');
        $visitDate = ($visitRaw !== '') ? Validator::validateDate($visitRaw) : null;

        $errors = [];
        if ($rating === null) {
            $errors['rating'] = 'Rating must be between 1 and 5.';
        }
        if (mb_strlen($title) < 3) {
            $errors['title'] = 'Review title must be at least 3 characters.';
        }
        if (mb_strlen($comment) < 5) {
            $errors['comment'] = 'Review comment must be at least 5 characters.';
        }
        if ($visitRaw !== '' && $visitDate === null) {
            $errors['visit_date'] = 'Visit date must be in YYYY-MM-DD format.';
        }
        if (!empty($errors)) {
            Response::error('Validation failed.', 422, $errors);
        }

        $this->reviewModel->update($id, [
            'rating'     => $rating,
            'title'      => $title,
            'comment'    => $comment,
            'visit_date' => $visitDate,
        ]);

        $updated = $this->reviewModel->findById($id);
        Response::success($updated, 'Review updated successfully.');
    }

    /**
     * DELETE /api/reviews/{id}
     * Delete a review (Owner or Admin only).
     */
    public function deleteReview(int $id, array $input = []): void
    {
        $user = AuthMiddleware::requireAuth();
        CsrfMiddleware::verifyForSessionAuth($user, $input);

        $existing = $this->reviewModel->findById($id);
        if ($existing === null) {
            Response::error('Review not found.', 404);
        }

        RoleMiddleware::requireOwnershipOrAdmin($user, (int) $existing['user_id']);

        $this->reviewModel->delete($id);
        Response::success(['deleted_id' => $id], 'Review deleted successfully.');
    }
}
