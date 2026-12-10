<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/Response.php';

/**
 * Role & Resource Ownership Authorization Middleware
 */
class RoleMiddleware
{
    public static function requireRole(array $user, array $allowedRoles): void
    {
        $role = $user['role'] ?? '';
        if (!in_array($role, $allowedRoles, true)) {
            Response::error('Forbidden: insufficient role permissions.', 403);
        }
    }

    /**
     * Ensures the authenticated user either owns the resource or has the Admin role.
     */
    public static function requireOwnershipOrAdmin(array $user, int $resourceOwnerId): void
    {
        $isOwner = ((int) ($user['id'] ?? 0) === $resourceOwnerId);
        $isAdmin = (($user['role'] ?? '') === 'Admin');

        if (!$isOwner && !$isAdmin) {
            Response::error('Forbidden: you can only modify or delete your own records.', 403);
        }
    }
}
