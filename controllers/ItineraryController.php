<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Trip.php';
require_once __DIR__ . '/../models/ItineraryItem.php';
require_once __DIR__ . '/../models/SavedPlace.php';
require_once __DIR__ . '/../services/WeatherService.php';
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../helpers/Validator.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../middleware/RoleMiddleware.php';
require_once __DIR__ . '/../middleware/RateLimiter.php';
require_once __DIR__ . '/../middleware/CsrfMiddleware.php';

/**
 * Member 1 Module (Issue #1): Itinerary & Destination Controller
 * - Relational CRUD on `trips` <-> `itinerary_items` (with optional `saved_places` link)
 * - External Weather API integration via `WeatherService` (Open-Meteo)
 * - Secure REST API (JWT / Session Auth + Ownership/Admin RBAC)
 * - Security Hardening (Prepared statements, XSS sanitization, CSRF check, Rate limiting)
 */
class ItineraryController
{
    private Trip $tripModel;
    private ItineraryItem $itemModel;
    private SavedPlace $savedPlaceModel;
    private WeatherService $weatherService;

    public function __construct()
    {
        $this->tripModel       = new Trip();
        $this->itemModel       = new ItineraryItem();
        $this->savedPlaceModel = new SavedPlace();
        $this->weatherService  = new WeatherService();
    }

    /**
     * GET /api/trips
     * List trips owned by the authenticated user, with optional status filter & pagination.
     */
    public function listTrips(array $queryParams): void
    {
        $user = AuthMiddleware::requireAuth();

        $status = null;
        if (!empty($queryParams['status'])) {
            $candidate = strtolower(Validator::sanitizeText($queryParams['status'], 20));
            if (in_array($candidate, ['upcoming', 'ongoing', 'past'], true)) {
                $status = $candidate;
            }
        }

        $page = Validator::validateIntRange($queryParams['page'] ?? 1, 1, 1000) ?? 1;
        $perPage = Validator::validateIntRange($queryParams['per_page'] ?? 6, 1, 50) ?? 6;
        $offset = ($page - 1) * $perPage;

        $userId = (int) $user['id'];
        $total = $this->tripModel->countByUser($userId, $status);
        $trips = $this->tripModel->getByUser($userId, $status, $perPage, $offset);

        Response::success([
            'trips'      => $trips,
            'pagination' => [
                'total'       => $total,
                'page'        => $page,
                'per_page'    => $perPage,
                'total_pages' => max(1, (int) ceil($total / $perPage)),
            ],
        ], 'Trips retrieved successfully.');
    }

    /**
     * POST /api/trips
     * Create a new trip and return generated itinerary days.
     */
    public function createTrip(array $input): void
    {
        $user = AuthMiddleware::requireAuth();
        CsrfMiddleware::verifyForSessionAuth($user, $input);
        RateLimiter::enforce('trips_write', 'user_' . $user['id'], 15, 60);

        $validated = $this->validateTripPayload($input);

        $tripId = $this->tripModel->create([
            'user_id'             => (int) $user['id'],
            'title'               => $validated['title'],
            'description'         => $validated['description'],
            'destination_city'    => $validated['destination_city'],
            'destination_country' => $validated['destination_country'],
            'start_date'          => $validated['start_date'],
            'end_date'            => $validated['end_date'],
            'cover_image'         => $validated['cover_image'],
            'cover_color'         => $validated['cover_color'],
        ]);

        $trip = $this->tripModel->findById($tripId);
        $days = Trip::generateDays($validated['start_date'], $validated['end_date']);

        Response::success([
            'trip' => $trip,
            'days' => $days,
        ], 'Trip created successfully.', 201);
    }

    /**
     * GET /api/trips/{id}
     * Retrieve a single trip with generated itinerary days and items.
     */
    public function showTrip(int $tripId): void
    {
        $user = AuthMiddleware::requireAuth();
        $trip = $this->requireTripAccess($tripId, $user);

        $days = Trip::generateDays((string) $trip['start_date'], (string) $trip['end_date']);
        $items = $this->itemModel->getByTripId($tripId);

        Response::success([
            'trip'  => $trip,
            'days'  => $days,
            'items' => $items,
        ], 'Trip details retrieved.');
    }

    /**
     * PUT /api/trips/{id}
     * Update an existing trip and unschedule items if dates fall outside the new range.
     */
    public function updateTrip(int $tripId, array $input): void
    {
        $user = AuthMiddleware::requireAuth();
        CsrfMiddleware::verifyForSessionAuth($user, $input);
        RateLimiter::enforce('trips_write', 'user_' . $user['id'], 15, 60);

        $existing = $this->requireTripAccess($tripId, $user);
        $validated = $this->validateTripPayload($input, $existing);

        $this->tripModel->update($tripId, $validated);
        $unscheduledCount = $this->itemModel->unscheduleOutOfRange(
            $tripId,
            $validated['start_date'],
            $validated['end_date']
        );

        $updated = $this->tripModel->findById($tripId);
        $days = Trip::generateDays($validated['start_date'], $validated['end_date']);

        Response::success([
            'trip'              => $updated,
            'days'              => $days,
            'unscheduled_count' => $unscheduledCount,
        ], 'Trip updated successfully.');
    }

    /**
     * DELETE /api/trips/{id}
     * Delete a trip and cascade-delete its itinerary items.
     */
    public function deleteTrip(int $tripId, array $input = []): void
    {
        $user = AuthMiddleware::requireAuth();
        CsrfMiddleware::verifyForSessionAuth($user, $input);
        RateLimiter::enforce('trips_write', 'user_' . $user['id'], 15, 60);

        $this->requireTripAccess($tripId, $user);
        $this->tripModel->delete($tripId);

        Response::success(['deleted_id' => $tripId], 'Trip deleted successfully.');
    }

    /**
     * GET /api/trips/{id}/itinerary
     * List itinerary items for a trip (optional ?day_date=YYYY-MM-DD or ?unscheduled=1).
     */
    public function listItinerary(int $tripId, array $queryParams): void
    {
        $user = AuthMiddleware::requireAuth();
        $trip = $this->requireTripAccess($tripId, $user);

        $unscheduledOnly = isset($queryParams['unscheduled'])
            && in_array((string) $queryParams['unscheduled'], ['1', 'true'], true);

        $dayDate = null;
        if (!$unscheduledOnly && !empty($queryParams['day_date'])) {
            $dayDate = Validator::validateDate((string) $queryParams['day_date']);
            if ($dayDate === null) {
                Response::error('Invalid day_date format. Use YYYY-MM-DD.', 422);
            }
        }

        $items = $this->itemModel->getByTripId($tripId, $dayDate, $unscheduledOnly);
        $days = Trip::generateDays((string) $trip['start_date'], (string) $trip['end_date']);

        Response::success([
            'trip'  => $trip,
            'days'  => $days,
            'items' => $items,
        ], 'Itinerary items retrieved.');
    }

    /**
     * POST /api/trips/{id}/itinerary
     * Add a destination / activity to a trip's itinerary.
     */
    public function createItineraryItem(int $tripId, array $input): void
    {
        $user = AuthMiddleware::requireAuth();
        CsrfMiddleware::verifyForSessionAuth($user, $input);
        RateLimiter::enforce('itinerary_write', 'user_' . $user['id'], 20, 60);

        $trip = $this->requireTripAccess($tripId, $user);
        $validated = $this->validateItineraryPayload($input, $trip);

        $itemId = $this->itemModel->create([
            'trip_id'        => $tripId,
            'saved_place_id' => $validated['saved_place_id'],
            'day_date'       => $validated['day_date'],
            'start_time'     => $validated['start_time'],
            'activity_title' => $validated['activity_title'],
            'location_name'  => $validated['location_name'],
            'notes'          => $validated['notes'],
        ]);

        $created = $this->itemModel->findById($itemId);
        Response::success($created, 'Destination added to itinerary.', 201);
    }

    /**
     * PUT /api/trips/{id}/itinerary/{itemId} or PUT /api/itinerary/{itemId}
     * Update an itinerary item's date, start time, notes, or details.
     */
    public function updateItineraryItem(int $itemId, array $input, ?int $expectedTripId = null): void
    {
        $user = AuthMiddleware::requireAuth();
        CsrfMiddleware::verifyForSessionAuth($user, $input);
        RateLimiter::enforce('itinerary_write', 'user_' . $user['id'], 20, 60);

        $existing = $this->itemModel->findById($itemId);
        if (!$existing) {
            Response::error('Itinerary item not found.', 404);
        }
        if ($expectedTripId !== null && (int) $existing['trip_id'] !== $expectedTripId) {
            Response::error('Itinerary item does not belong to this trip.', 404);
        }

        RoleMiddleware::requireOwnershipOrAdmin($user, (int) $existing['trip_user_id']);

        $trip = $this->tripModel->findById((int) $existing['trip_id']);
        if (!$trip) {
            Response::error('Parent trip not found.', 404);
        }

        $merged = [
            'saved_place_id' => array_key_exists('saved_place_id', $input) ? $input['saved_place_id'] : $existing['saved_place_id'],
            'day_date'       => array_key_exists('day_date', $input) ? $input['day_date'] : $existing['day_date'],
            'start_time'     => array_key_exists('start_time', $input) ? $input['start_time'] : $existing['start_time'],
            'activity_title' => array_key_exists('activity_title', $input) ? $input['activity_title'] : $existing['activity_title'],
            'location_name'  => array_key_exists('location_name', $input) ? $input['location_name'] : $existing['location_name'],
            'notes'          => array_key_exists('notes', $input) ? $input['notes'] : $existing['notes'],
        ];

        $validated = $this->validateItineraryPayload($merged, $trip);
        $this->itemModel->update($itemId, $validated);

        $updated = $this->itemModel->findById($itemId);
        Response::success($updated, 'Itinerary item updated successfully.');
    }

    /**
     * DELETE /api/trips/{id}/itinerary/{itemId} or DELETE /api/itinerary/{itemId}
     * Delete an itinerary item.
     */
    public function deleteItineraryItem(int $itemId, array $input = [], ?int $expectedTripId = null): void
    {
        $user = AuthMiddleware::requireAuth();
        CsrfMiddleware::verifyForSessionAuth($user, $input);
        RateLimiter::enforce('itinerary_write', 'user_' . $user['id'], 20, 60);

        $existing = $this->itemModel->findById($itemId);
        if (!$existing) {
            Response::error('Itinerary item not found.', 404);
        }
        if ($expectedTripId !== null && (int) $existing['trip_id'] !== $expectedTripId) {
            Response::error('Itinerary item does not belong to this trip.', 404);
        }

        RoleMiddleware::requireOwnershipOrAdmin($user, (int) $existing['trip_user_id']);
        $this->itemModel->delete($itemId);

        Response::success(['deleted_id' => $itemId], 'Itinerary item removed.');
    }

    /**
     * GET /api/trips/{id}/weather
     * Fetch external weather forecast for a trip's destination.
     */
    public function weather(int $tripId): void
    {
        $user = AuthMiddleware::requireAuth();
        RateLimiter::enforce('trip_weather', 'user_' . $user['id'], 20, 60);

        $trip = $this->requireTripAccess($tripId, $user);
        $forecast = $this->weatherService->getForecastForTrip($trip);

        Response::success($forecast, 'Weather forecast retrieved.');
    }

    /**
     * Load trip and enforce ownership or Admin access.
     */
    private function requireTripAccess(int $tripId, array $user): array
    {
        $trip = $this->tripModel->findById($tripId);
        if (!$trip) {
            Response::error('Trip not found.', 404);
        }

        RoleMiddleware::requireOwnershipOrAdmin($user, (int) $trip['user_id']);
        return $trip;
    }

    /**
     * Validate and sanitize trip creation/update payload.
     */
    private function validateTripPayload(array $input, ?array $existing = null): array
    {
        $title = Validator::sanitizeText($input['title'] ?? '', 150);
        $city = Validator::sanitizeText($input['destination_city'] ?? '', 100);
        $country = Validator::sanitizeText($input['destination_country'] ?? '', 100);
        $description = Validator::sanitizeText($input['description'] ?? '', 2000);
        $startDate = Validator::validateDate(isset($input['start_date']) ? (string) $input['start_date'] : null);
        $endDate = Validator::validateDate(isset($input['end_date']) ? (string) $input['end_date'] : null);

        $errors = [];
        if (mb_strlen($title) < 2) {
            $errors['title'] = 'Trip name must be at least 2 characters.';
        }
        if (mb_strlen($city) < 2) {
            $errors['destination_city'] = 'Destination city must be at least 2 characters.';
        }
        if (mb_strlen($country) < 2) {
            $errors['destination_country'] = 'Destination country must be at least 2 characters.';
        }
        if ($startDate === null) {
            $errors['start_date'] = 'Valid start date (YYYY-MM-DD) is required.';
        }
        if ($endDate === null) {
            $errors['end_date'] = 'Valid end date (YYYY-MM-DD) is required.';
        }
        if ($startDate !== null && $endDate !== null && $endDate < $startDate) {
            $errors['end_date'] = 'End date must not be earlier than start date.';
        }

        $coverImage = null;
        if (!empty($input['cover_image'])) {
            $rawImage = Validator::sanitizeText($input['cover_image'], 255);
            if (preg_match('#^(https?://|/)#i', $rawImage)) {
                $coverImage = $rawImage;
            } else {
                $errors['cover_image'] = 'Cover image must be a valid URL or relative path.';
            }
        }

        $coverColor = $existing['cover_color'] ?? null;
        if (!empty($input['cover_color'])) {
            $rawColor = trim((string) $input['cover_color']);
            if (preg_match('/^#[0-9A-Fa-f]{6}$/', $rawColor)) {
                $coverColor = strtoupper($rawColor);
            } else {
                $errors['cover_color'] = 'Cover color must be a 6-digit hex color.';
            }
        } elseif ($coverColor === null) {
            $coverColor = Trip::pickRandomCoverColor();
        }

        if (!empty($errors)) {
            Response::error('Validation failed.', 422, $errors);
        }

        return [
            'title'               => $title,
            'description'         => $description !== '' ? $description : null,
            'destination_city'    => $city,
            'destination_country' => $country,
            'start_date'          => $startDate,
            'end_date'            => $endDate,
            'cover_image'         => $coverImage,
            'cover_color'         => $coverColor,
        ];
    }

    /**
     * Validate and sanitize itinerary item payload.
     */
    private function validateItineraryPayload(array $input, array $trip): array
    {
        $errors = [];

        $savedPlaceId = null;
        $savedPlace = null;
        if (isset($input['saved_place_id']) && $input['saved_place_id'] !== '' && $input['saved_place_id'] !== null) {
            $parsedId = Validator::validateIntRange($input['saved_place_id'], 1, PHP_INT_MAX);
            if ($parsedId === null) {
                $errors['saved_place_id'] = 'Invalid saved place ID.';
            } else {
                $savedPlace = $this->savedPlaceModel->findById($parsedId);
                if (!$savedPlace) {
                    $errors['saved_place_id'] = 'Selected saved place was not found.';
                } else {
                    $savedPlaceId = $parsedId;
                }
            }
        }

        $activityTitle = Validator::sanitizeText($input['activity_title'] ?? '', 150);
        if ($activityTitle === '' && $savedPlace !== null) {
            $activityTitle = Validator::sanitizeText($savedPlace['name'], 150);
        }
        if (mb_strlen($activityTitle) < 2) {
            $errors['activity_title'] = 'Destination or activity name is required.';
        }

        $locationName = Validator::sanitizeText($input['location_name'] ?? '', 150);
        if ($locationName === '' && $savedPlace !== null) {
            $locParts = array_filter([
                $savedPlace['city'] ?? '',
                $savedPlace['country_name'] ?? '',
            ]);
            $locationName = Validator::sanitizeText(implode(', ', $locParts), 150);
        }

        $dayDate = null;
        if (isset($input['day_date']) && trim((string) $input['day_date']) !== '') {
            $dayDate = Validator::validateDate((string) $input['day_date']);
            if ($dayDate === null) {
                $errors['day_date'] = 'Invalid date format. Use YYYY-MM-DD.';
            } elseif ($dayDate < $trip['start_date'] || $dayDate > $trip['end_date']) {
                $errors['day_date'] = 'Visit date must fall within the trip date range ('
                    . $trip['start_date'] . ' to ' . $trip['end_date'] . ').';
            }
        }

        $startTime = null;
        if (isset($input['start_time']) && trim((string) $input['start_time']) !== '') {
            $rawTime = trim((string) $input['start_time']);
            if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $rawTime, $m)) {
                $startTime = sprintf('%s:%s:%s', $m[1], $m[2], $m[3] ?? '00');
            } else {
                $errors['start_time'] = 'Invalid start time format. Use HH:MM.';
            }
        }

        $notes = Validator::sanitizeText($input['notes'] ?? '', 2000);

        if (!empty($errors)) {
            Response::error('Validation failed.', 422, $errors);
        }

        return [
            'saved_place_id' => $savedPlaceId,
            'day_date'       => $dayDate,
            'start_time'     => $startTime,
            'activity_title' => $activityTitle,
            'location_name'  => $locationName !== '' ? $locationName : null,
            'notes'          => $notes !== '' ? $notes : null,
        ];
    }
}
