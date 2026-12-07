<?php

namespace App\models;

use DateTimeImmutable;
use Flight;

class OrderModel
{
    public const STATUSES = ['en_cours', 'livree', 'payee', 'annulee'];

    public const SORTS = [
        'date'     => 'o.created_at',
        'customer' => 'c.name COLLATE NOCASE',
        'status'   => 'o.status',
        'total'    => 'total',
    ];

    public static function search(
        array $filters = [],
        string $sort = 'date',
        string $direction = 'desc',
        int $limit = 10,
        int $offset = 0
    ): array {
        [$where, $params] = self::where($filters);

        return [
            'rows'  => self::rows($where, $params, self::orderBy($sort, $direction), $limit, $offset),
            'total' => self::count($where, $params),
        ];
    }

    public static function customerOptions(): array
    {
        return Flight::db()->fetchPairs('SELECT id, name FROM customers ORDER BY name COLLATE NOCASE');
    }

    private static function count(string $where, array $params): int
    {
        return (int) Flight::db()->fetchField("SELECT COUNT(*) FROM orders o $where", $params);
    }

    private static function rows(string $where, array $params, string $orderBy, int $limit, int $offset): array
    {
        return Flight::db()->fetchAll(
            "SELECT o.id, o.customer_id, o.user_id, o.status, o.created_at,
                    c.name AS customer_name,
                    COALESCE(SUM(l.quantity * l.unit_price), 0) AS total
             FROM orders o
             JOIN customers c ON c.id = o.customer_id
             LEFT JOIN order_lines l ON l.order_id = o.id
             $where
             GROUP BY o.id
             ORDER BY $orderBy
             LIMIT CAST(? AS INTEGER) OFFSET CAST(? AS INTEGER)",
            [...$params, max(1, $limit), max(0, $offset)]
        );
    }

    private static function orderBy(string $sort, string $direction): string
    {
        $column = self::SORTS[$sort] ?? self::SORTS['date'];
        $way    = strtolower($direction) === 'asc' ? 'ASC' : 'DESC';

        return "$column $way, o.id $way";
    }

    private static function where(array $filters): array
    {
        $values = [
            'o.status = ?'                      => self::status($filters['status'] ?? null),
            'o.customer_id = ?'                 => self::id($filters['customer_id'] ?? null),
            'o.created_at >= ?'                 => self::date($filters['date_from'] ?? null),
            "o.created_at < date(?, '+1 day')" => self::date($filters['date_to'] ?? null),
        ];
        $values = array_filter($values, fn ($value) => $value !== null);

        $where = $values ? 'WHERE ' . implode(' AND ', array_keys($values)) : '';

        return [$where, array_values($values)];
    }

    public static function status(mixed $value): ?string
    {
        return in_array($value, self::STATUSES, true) ? $value : null;
    }

    public static function id(mixed $value): ?int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $id === false ? null : $id;
    }

    public static function date(mixed $value): ?string
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }
}
