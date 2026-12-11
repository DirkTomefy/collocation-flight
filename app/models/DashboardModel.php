<?php

namespace App\models;

use DateTimeImmutable;
use Flight;

class DashboardModel
{
    private const REVENUE_STATUSES = ['validated', 'delivered'];
    private const PENDING_STATUSES = ['draft', 'validated'];
    public const MAX_DAYS = 366;

    public static function dailyRevenue(string $from, string $to): array
    {
        $days = self::days($from, $to);

        if ($days === []) {
            return [];
        }

        [$where, $params] = OrderModel::where(['date_from' => $from, 'date_to' => array_key_last($days)]);

        $rows = Flight::db()->fetchAll(
            "SELECT date(o.created_at) AS day, SUM(l.quantity * l.unit_price) AS amount
             FROM orders o
             JOIN order_lines l ON l.order_id = o.id
             $where AND o.status IN (?, ?)
             GROUP BY day",
            [...$params, ...self::REVENUE_STATUSES]
        );

        foreach ($rows as $row) {
            $days[$row['day']] = (int) $row['amount'];
        }

        return $days;
    }

    public static function ordersCount(string $from, string $to): int
    {
        return self::count(['date_from' => $from, 'date_to' => $to]);
    }

    public static function pendingCount(string $from, string $to): int
    {
        $count = 0;
        foreach (self::PENDING_STATUSES as $status) {
            $count += self::count(['status' => $status, 'date_from' => $from, 'date_to' => $to]);
        }

        return $count;
    }

    private static function count(array $filters): int
    {
        [$where, $params] = OrderModel::where($filters);

        return (int) Flight::db()->fetchField("SELECT COUNT(*) FROM orders o $where", $params);
    }

    private static function days(string $from, string $to): array
    {
        if (OrderModel::date($from) === null || OrderModel::date($to) === null) {
            return [];
        }

        $days = [];
        $day = new DateTimeImmutable($from);

        while ($day->format('Y-m-d') <= $to && count($days) < self::MAX_DAYS) {
            $days[$day->format('Y-m-d')] = 0;
            $day = $day->modify('+1 day');
        }

        return $days;
    }
}
