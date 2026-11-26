<?php

declare(strict_types=1);

namespace App\Services;

use App\Database\Connection;
use PDO;
use RuntimeException;

final class PlatformAdminService
{
    public function isAdmin(int $userId): bool
    {
        $statement = Connection::create()->prepare('SELECT 1 FROM platform_admins WHERE user_id = :user_id AND mfa_enabled = 0');
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchColumn() !== false;
    }

    public function users(): array
    {
        return Connection::create()->query('SELECT id, name, email, email_verified_at, active, created_at FROM users ORDER BY created_at DESC')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function workspaces(): array
    {
        return Connection::create()->query('SELECT w.id, w.name, w.active, w.created_at, u.email AS owner_email FROM workspaces w INNER JOIN users u ON u.id = w.owner_user_id ORDER BY w.created_at DESC')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function setUserActive(int $adminId, int $userId, bool $active): bool
    {
        if ($adminId === $userId) throw new RuntimeException('An administrator cannot suspend themselves');
        $statement = Connection::create()->prepare('UPDATE users SET active = :active WHERE id = :user_id');
        $statement->execute(['active' => $active ? 1 : 0, 'user_id' => $userId]);
        $audit = Connection::create()->prepare('INSERT INTO admin_audit_logs (admin_user_id, action, target_type, target_id, metadata) VALUES (:admin_id, :action, \'user\', :target_id, :metadata)');
        $audit->execute(['admin_id' => $adminId, 'action' => $active ? 'user.activate' : 'user.suspend', 'target_id' => (string) $userId, 'metadata' => json_encode(['active' => $active], JSON_THROW_ON_ERROR)]);
        return $statement->rowCount() > 0;
    }
}
