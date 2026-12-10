<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

/**
 * Member 1 Module (Issue #1): ItineraryItem Model
 * Relational CRUD on `itinerary_items` joined with `trips` and optional `saved_places`.
 */
class ItineraryItem
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * List itinerary items for a trip, optionally filtered by date or unscheduled status.
     * Results are ordered chronologically: scheduled dates first, then start_time ASC (NULLs last).
     */
    public function getByTripId(int $tripId, ?string $dayDate = null, bool $unscheduledOnly = false): array
    {
        $sql = '
            SELECT
                ii.*,
                sp.name AS saved_place_name,
                sp.city AS saved_place_city,
                sp.country_name AS saved_place_country,
                sp.latitude AS saved_place_lat,
                sp.longitude AS saved_place_lng
            FROM itinerary_items ii
            LEFT JOIN saved_places sp ON sp.id = ii.saved_place_id
            WHERE ii.trip_id = :trip_id
        ';

        $params = [':trip_id' => $tripId];

        if ($unscheduledOnly) {
            $sql .= ' AND ii.day_date IS NULL';
        } elseif ($dayDate !== null && $dayDate !== '') {
            $sql .= ' AND ii.day_date = :day_date';
            $params[':day_date'] = $dayDate;
        }

        $sql .= '
            ORDER BY
                (ii.day_date IS NULL) ASC,
                ii.day_date ASC,
                (ii.start_time IS NULL) ASC,
                ii.start_time ASC,
                ii.id ASC
        ';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Find a single itinerary item by ID, including owning trip's user_id for RBAC checks.
     */
    public function findById(int $id): ?array
    {
        $sql = '
            SELECT
                ii.*,
                t.user_id AS trip_user_id,
                t.start_date AS trip_start_date,
                t.end_date AS trip_end_date,
                sp.name AS saved_place_name,
                sp.city AS saved_place_city,
                sp.country_name AS saved_place_country
            FROM itinerary_items ii
            INNER JOIN trips t ON t.id = ii.trip_id
            LEFT JOIN saved_places sp ON sp.id = ii.saved_place_id
            WHERE ii.id = :id
            LIMIT 1
        ';

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Create a new itinerary item.
     */
    public function create(array $data): int
    {
        $sql = '
            INSERT INTO itinerary_items (
                trip_id, saved_place_id, day_date, start_time,
                activity_title, location_name, notes
            ) VALUES (
                :trip_id, :saved_place_id, :day_date, :start_time,
                :activity_title, :location_name, :notes
            )
        ';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':trip_id'        => (int) $data['trip_id'],
            ':saved_place_id' => !empty($data['saved_place_id']) ? (int) $data['saved_place_id'] : null,
            ':day_date'       => !empty($data['day_date']) ? $data['day_date'] : null,
            ':start_time'     => !empty($data['start_time']) ? $data['start_time'] : null,
            ':activity_title' => $data['activity_title'],
            ':location_name'  => $data['location_name'] ?? null,
            ':notes'          => $data['notes'] ?? null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Update an existing itinerary item.
     */
    public function update(int $id, array $data): bool
    {
        $sql = '
            UPDATE itinerary_items
            SET
                saved_place_id = :saved_place_id,
                day_date = :day_date,
                start_time = :start_time,
                activity_title = :activity_title,
                location_name = :location_name,
                notes = :notes
            WHERE id = :id
        ';

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id'             => $id,
            ':saved_place_id' => !empty($data['saved_place_id']) ? (int) $data['saved_place_id'] : null,
            ':day_date'       => !empty($data['day_date']) ? $data['day_date'] : null,
            ':start_time'     => !empty($data['start_time']) ? $data['start_time'] : null,
            ':activity_title' => $data['activity_title'],
            ':location_name'  => $data['location_name'] ?? null,
            ':notes'          => $data['notes'] ?? null,
        ]);
    }

    /**
     * Delete an itinerary item.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM itinerary_items WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Move items outside a trip's updated date range back to Unscheduled (day_date = NULL).
     */
    public function unscheduleOutOfRange(int $tripId, string $startDate, string $endDate): int
    {
        $sql = '
            UPDATE itinerary_items
            SET day_date = NULL
            WHERE trip_id = :trip_id
              AND day_date IS NOT NULL
              AND (day_date < :start_date OR day_date > :end_date)
        ';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':trip_id'    => $tripId,
            ':start_date' => $startDate,
            ':end_date'   => $endDate,
        ]);

        return $stmt->rowCount();
    }
}
