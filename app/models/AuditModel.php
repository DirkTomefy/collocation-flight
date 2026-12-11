<?php

namespace App\models;

use Flight;
use InvalidArgumentException;

class AuditModel
{
    public const ACTIONS = ['login_failed', 'soft_delete', 'hard_delete', 'role_change'];

    public static function record(
        string $action,
        ?int $userId = null,
        ?string $targetType = null,
        ?int $targetId = null,
        ?string $details = null
    ): void {
        if (!in_array($action, self::ACTIONS, true)) {
            throw new InvalidArgumentException("Action inconnue : $action");
        }

        Flight::db()->insert('audit_logs', [
            'user_id'     => $userId,
            'action'      => $action,
            'target_type' => $targetType,
            'target_id'   => $targetId,
            'details'     => $details === null ? null : mb_substr($details, 0, 255),
        ]);
    }

    public static function search(array $filters = [], int $limit = 20, int $offset = 0): array
    {
        [$where, $params] = self::where($filters);

        $rows = Flight::db()->fetchAll(
            "SELECT a.id, a.user_id, a.action, a.target_type, a.target_id, a.details, a.created_at,
                    u.name AS user_name
             FROM audit_logs a
             LEFT JOIN users u ON u.id = a.user_id
             $where
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT CAST(? AS INTEGER) OFFSET CAST(? AS INTEGER)",
            [...$params, max(1, min($limit, 100)), max(0, $offset)]
        );
        $total = (int) Flight::db()->fetchField("SELECT COUNT(*) FROM audit_logs a $where", $params);

        return ['rows' => $rows, 'total' => $total];
    }

    private static function where(array $filters): array
    {
        $action = $filters['action'] ?? null;
        $values = array_filter([
            'a.action = ?'                     => in_array($action, self::ACTIONS, true) ? $action : null,
            'a.user_id = ?'                    => OrderModel::id($filters['user_id'] ?? null),
            'a.created_at >= ?'                => OrderModel::date($filters['date_from'] ?? null),
            "a.created_at < date(?, '+1 day')" => OrderModel::date($filters['date_to'] ?? null),
        ], fn ($value) => $value !== null);

        $where = $values ? 'WHERE ' . implode(' AND ', array_keys($values)) : '';

        return [$where, array_values($values)];
    }
}
