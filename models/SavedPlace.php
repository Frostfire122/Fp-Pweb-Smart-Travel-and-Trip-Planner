<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

/**
 * Member 3 Module: SavedPlace Model
 * Relational CRUD on `saved_places` joined with `users` and aggregated `reviews`.
 */
class SavedPlace
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * List saved places (optionally filtered by user_id or country_code) with review stats.
     */
    public function getAll(?int $filterUserId = null, ?string $countryCode = null): array
    {
        $sql = '
            SELECT
                sp.*,
                u.name AS saved_by_name,
                COUNT(r.id) AS review_count,
                ROUND(COALESCE(AVG(r.rating), 0), 1) AS average_rating
            FROM saved_places sp
            INNER JOIN users u ON u.id = sp.user_id
            LEFT JOIN reviews r ON r.saved_place_id = sp.id
            WHERE 1 = 1
        ';

        $params = [];
        if ($filterUserId !== null) {
            $sql .= ' AND sp.user_id = :user_id';
            $params[':user_id'] = $filterUserId;
        }
        if ($countryCode !== null && $countryCode !== '') {
            $sql .= ' AND sp.country_code = :country_code';
            $params[':country_code'] = strtoupper($countryCode);
        }

        $sql .= ' GROUP BY sp.id, u.name ORDER BY sp.created_at DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Find a single saved place by ID with owner info and review aggregation.
     */
    public function findById(int $id): ?array
    {
        $sql = '
            SELECT
                sp.*,
                u.name AS saved_by_name,
                COUNT(r.id) AS review_count,
                ROUND(COALESCE(AVG(r.rating), 0), 1) AS average_rating
            FROM saved_places sp
            INNER JOIN users u ON u.id = sp.user_id
            LEFT JOIN reviews r ON r.saved_place_id = sp.id
            WHERE sp.id = :id
            GROUP BY sp.id, u.name
            LIMIT 1
        ';

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Create a new saved place record.
     */
    public function create(array $data): int
    {
        $sql = '
            INSERT INTO saved_places (
                user_id, external_place_id, name, category,
                country_name, country_code, city, address,
                latitude, longitude, currency_code, travel_notes
            ) VALUES (
                :user_id, :external_place_id, :name, :category,
                :country_name, :country_code, :city, :address,
                :latitude, :longitude, :currency_code, :travel_notes
            )
        ';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':user_id'           => (int) $data['user_id'],
            ':external_place_id' => $data['external_place_id'] ?? null,
            ':name'              => $data['name'],
            ':category'          => $data['category'] ?? 'destination',
            ':country_name'      => $data['country_name'],
            ':country_code'      => $data['country_code'] ?? null,
            ':city'              => $data['city'] ?? null,
            ':address'           => $data['address'] ?? null,
            ':latitude'          => $data['latitude'] ?? null,
            ':longitude'         => $data['longitude'] ?? null,
            ':currency_code'     => $data['currency_code'] ?? null,
            ':travel_notes'      => $data['travel_notes'] ?? null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Update an existing saved place record.
     */
    public function update(int $id, array $data): bool
    {
        $sql = '
            UPDATE saved_places
            SET
                name = :name,
                category = :category,
                city = :city,
                address = :address,
                travel_notes = :travel_notes
            WHERE id = :id
        ';

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id'           => $id,
            ':name'         => $data['name'],
            ':category'     => $data['category'],
            ':city'         => $data['city'] ?? null,
            ':address'      => $data['address'] ?? null,
            ':travel_notes' => $data['travel_notes'] ?? null,
        ]);
    }

    /**
     * Delete a saved place (cascades to reviews via FK constraint).
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM saved_places WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
