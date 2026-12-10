<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

/**
 * Shared User Model (Login & Role Management)
 */
class User
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT id, name, email, password_hash, role, created_at FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => strtolower(trim($email))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, name, email, role, created_at FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(string $name, string $email, string $plainPassword, string $role = 'Traveler'): int
    {
        $allowedRole = in_array($role, ['Admin', 'Traveler'], true) ? $role : 'Traveler';
        $hash = password_hash($plainPassword, PASSWORD_BCRYPT);

        $stmt = $this->db->prepare(
            'INSERT INTO users (name, email, password_hash, role) VALUES (:name, :email, :password_hash, :role)'
        );
        $stmt->execute([
            ':name'          => $name,
            ':email'         => strtolower(trim($email)),
            ':password_hash' => $hash,
            ':role'          => $allowedRole,
        ]);

        return (int) $this->db->lastInsertId();
    }
}
