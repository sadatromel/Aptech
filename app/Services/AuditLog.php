<?php

declare(strict_types=1);

namespace App\Services;

use Core\Container;
use Core\Database;

/**
 * Writes to audit_logs: who did what to which record, from where. Recording
 * must never stop the action being recorded, so failures are only logged.
 */
final class AuditLog
{
    public static function record(string $action, string $entityType, ?int $entityId, string $description): void
    {
        try {
            $userId = (int) ($_SESSION['user_id'] ?? 0);
            Container::get(Database::class)->insert('audit_logs', [
                'user_id' => $userId > 0 ? $userId : null,
                'action' => substr($action, 0, 50),
                'entity_type' => substr($entityType, 0, 50),
                'entity_id' => $entityId,
                'description' => $description,
                'ip_address' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45) ?: null,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            ]);
        } catch (\Throwable $e) {
            error_log('[audit] ' . $e->getMessage());
        }
    }

    /** Latest entries, optionally only for some entity types. */
    public static function latest(int $limit = 20, array $entityTypes = []): array
    {
        $db = Container::get(Database::class);
        $sql = 'SELECT a.*, u.username FROM audit_logs a LEFT JOIN users u ON u.user_id = a.user_id';
        $params = [];
        if ($entityTypes) {
            $sql .= ' WHERE a.entity_type IN (' . implode(',', array_fill(0, count($entityTypes), '?')) . ')';
            $params = $entityTypes;
        }
        $sql .= ' ORDER BY a.log_id DESC LIMIT ' . max(1, $limit);
        return $db->query($sql, $params)->fetchAll(\PDO::FETCH_ASSOC);
    }
}
