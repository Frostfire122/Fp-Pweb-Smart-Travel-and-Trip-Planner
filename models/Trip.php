<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

/**
 * Member 1 Module (Issue #1): Trip Model
 * Relational CRUD on `trips` joined with `users` and aggregated `itinerary_items`.
 */
class Trip
{
    /**
     * Customizable pastel cover color palette used when no cover_image is set.
     * Modify this array to change the auto-generated trip card cover colors.
     */
    public const COVER_PALETTE = [
        '#FFE0E0', // Soft Rose
        '#E0F2FE', // Sky Mist
        '#DCFCE7', // Mint Leaf
        '#FEF3C7', // Warm Sand
        '#F3E8FF', // Lavender Haze
        '#FCE7F3', // Blossom Pink
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Pick a random cover color from COVER_PALETTE.
     */
    public static function pickRandomCoverColor(): string
    {
        return self::COVER_PALETTE[array_rand(self::COVER_PALETTE)];
    }

    /**
     * List trips for a user (optionally filtered by status: upcoming, ongoing, past)
     * with destination count aggregation and optional pagination.
     */
    public function getByUser(int $userId, ?string $status = null, ?int $limit = null, int $offset = 0): array
    {
        $today = date('Y-m-d');
        $params = [':user_id' => $userId];
        $statusClause = $this->buildStatusClause($status, $today, $params);

        $orderBy = match ($status) {
            'upcoming', 'ongoing' => 't.start_date ASC, t.id DESC',
            'past'                => 't.end_date DESC, t.id DESC',
            default               => 't.start_date DESC, t.id DESC',
        };

        $sql = "
            SELECT
                t.*,
                u.name AS owner_name,
                COUNT(ii.id) AS destination_count
            FROM trips t
            INNER JOIN users u ON u.id = t.user_id
            LEFT JOIN itinerary_items ii ON ii.trip_id = t.id
            WHERE t.user_id = :user_id
            {$statusClause}
            GROUP BY t.id, u.name
            ORDER BY {$orderBy}
        ";

        if ($limit !== null) {
            $sql .= ' LIMIT :limit OFFSET :offset';
        }

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        if ($limit !== null) {
            $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
            $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        }

        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Count total trips for a user (optionally filtered by status) for pagination.
     */
    public function countByUser(int $userId, ?string $status = null): int
    {
        $today = date('Y-m-d');
        $params = [':user_id' => $userId];
        $statusClause = $this->buildStatusClause($status, $today, $params);

        $sql = "
            SELECT COUNT(*)
            FROM trips t
            WHERE t.user_id = :user_id
            {$statusClause}
        ";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * Find a single trip by ID with owner info and destination count.
     */
    public function findById(int $id): ?array
    {
        $sql = '
            SELECT
                t.*,
                u.name AS owner_name,
                COUNT(ii.id) AS destination_count
            FROM trips t
            INNER JOIN users u ON u.id = t.user_id
            LEFT JOIN itinerary_items ii ON ii.trip_id = t.id
            WHERE t.id = :id
            GROUP BY t.id, u.name
            LIMIT 1
        ';

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Create a new trip record.
     */
    public function create(array $data): int
    {
        $coverColor = !empty($data['cover_color'])
            ? (string) $data['cover_color']
            : self::pickRandomCoverColor();

        $sql = '
            INSERT INTO trips (
                user_id, title, description, destination_city,
                destination_country, start_date, end_date,
                cover_image, cover_color
            ) VALUES (
                :user_id, :title, :description, :destination_city,
                :destination_country, :start_date, :end_date,
                :cover_image, :cover_color
            )
        ';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':user_id'             => (int) $data['user_id'],
            ':title'               => $data['title'],
            ':description'         => $data['description'] ?? null,
            ':destination_city'    => $data['destination_city'],
            ':destination_country' => $data['destination_country'],
            ':start_date'          => $data['start_date'],
            ':end_date'            => $data['end_date'],
            ':cover_image'         => $data['cover_image'] ?? null,
            ':cover_color'         => $coverColor,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Update an existing trip record.
     */
    public function update(int $id, array $data): bool
    {
        $sql = '
            UPDATE trips
            SET
                title = :title,
                description = :description,
                destination_city = :destination_city,
                destination_country = :destination_country,
                start_date = :start_date,
                end_date = :end_date,
                cover_image = :cover_image,
                cover_color = :cover_color
            WHERE id = :id
        ';

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id'                  => $id,
            ':title'               => $data['title'],
            ':description'         => $data['description'] ?? null,
            ':destination_city'    => $data['destination_city'],
            ':destination_country' => $data['destination_country'],
            ':start_date'          => $data['start_date'],
            ':end_date'            => $data['end_date'],
            ':cover_image'         => $data['cover_image'] ?? null,
            ':cover_color'         => $data['cover_color'] ?? self::pickRandomCoverColor(),
        ]);
    }

    /**
     * Delete a trip (cascades to itinerary_items via FK constraint).
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM trips WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Generate inclusive itinerary days from start_date to end_date.
     *
     * @return array<int, array{day_number: int, date: string, label: string, formatted_date: string}>
     */
    public static function generateDays(string $startDate, string $endDate): array
    {
        $start = DateTimeImmutable::createFromFormat('Y-m-d', $startDate);
        $end   = DateTimeImmutable::createFromFormat('Y-m-d', $endDate);
        if (!$start || !$end || $end < $start) {
            return [];
        }

        $days = [];
        $current = $start;
        $dayNumber = 1;
        $oneDay = new DateInterval('P1D');

        while ($current <= $end) {
            $days[] = [
                'day_number'     => $dayNumber,
                'date'           => $current->format('Y-m-d'),
                'label'          => 'Day ' . $dayNumber,
                'formatted_date' => $current->format('j F Y'),
            ];
            $current = $current->add($oneDay);
            $dayNumber++;
        }

        return $days;
    }

    /**
     * Build SQL WHERE clause fragment for trip status filtering.
     */
    private function buildStatusClause(?string $status, string $today, array &$params): string
    {
        if ($status === 'upcoming') {
            $params[':today'] = $today;
            return ' AND t.start_date > :today';
        }
        if ($status === 'ongoing') {
            $params[':today_start'] = $today;
            $params[':today_end']   = $today;
            return ' AND t.start_date <= :today_start AND t.end_date >= :today_end';
        }
        if ($status === 'past') {
            $params[':today'] = $today;
            return ' AND t.end_date < :today';
        }
        return '';
    }
}
