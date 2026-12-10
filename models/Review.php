<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

/**
 * Member 3 Module: Review Model
 * Relational CRUD on `reviews` linked to `saved_places` and `users`.
 */
class Review
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Get all reviews for a specific saved place, joined with reviewer name.
     */
    public function getByPlaceId(int $savedPlaceId): array
    {
        $sql = '
            SELECT
                r.*,
                u.name AS reviewer_name,
                u.role AS reviewer_role,
                sp.name AS place_name
            FROM reviews r
            INNER JOIN users u ON u.id = r.user_id
            INNER JOIN saved_places sp ON sp.id = r.saved_place_id
            WHERE r.saved_place_id = :saved_place_id
            ORDER BY r.created_at DESC
        ';

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':saved_place_id', $savedPlaceId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get recent reviews across all saved places.
     */
    public function getRecent(int $limit = 20): array
    {
        $sql = '
            SELECT
                r.*,
                u.name AS reviewer_name,
                sp.name AS place_name,
                sp.country_name
            FROM reviews r
            INNER JOIN users u ON u.id = r.user_id
            INNER JOIN saved_places sp ON sp.id = r.saved_place_id
            ORDER BY r.created_at DESC
            LIMIT :limit
        ';

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Find a single review by ID.
     */
    public function findById(int $id): ?array
    {
        $sql = '
            SELECT
                r.*,
                u.name AS reviewer_name,
                sp.name AS place_name
            FROM reviews r
            INNER JOIN users u ON u.id = r.user_id
            INNER JOIN saved_places sp ON sp.id = r.saved_place_id
            WHERE r.id = :id
            LIMIT 1
        ';

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Create a new review on a saved place.
     */
    public function create(array $data): int
    {
        $sql = '
            INSERT INTO reviews (saved_place_id, user_id, rating, title, comment, visit_date)
            VALUES (:saved_place_id, :user_id, :rating, :title, :comment, :visit_date)
        ';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':saved_place_id' => (int) $data['saved_place_id'],
            ':user_id'        => (int) $data['user_id'],
            ':rating'         => (int) $data['rating'],
            ':title'          => $data['title'],
            ':comment'        => $data['comment'],
            ':visit_date'     => $data['visit_date'] ?? null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Update an existing review.
     */
    public function update(int $id, array $data): bool
    {
        $sql = '
            UPDATE reviews
            SET
                rating = :rating,
                title = :title,
                comment = :comment,
                visit_date = :visit_date
            WHERE id = :id
        ';

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id'         => $id,
            ':rating'     => (int) $data['rating'],
            ':title'      => $data['title'],
            ':comment'    => $data['comment'],
            ':visit_date' => $data['visit_date'] ?? null,
        ]);
    }

    /**
     * Delete a review by ID.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM reviews WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
