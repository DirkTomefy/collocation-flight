<?php

namespace App\models;

use Flight;

class TrashModel
{
    private const LIST = [
        'orders'    => "SELECT t.id, 'Commande n° ' || t.id || ' · ' || c.name AS label, t.deleted_at, 0 AS blocked
                        FROM orders t JOIN customers c ON c.id = t.customer_id",
        'customers' => 'SELECT t.id, t.name AS label, t.deleted_at,
                               EXISTS (SELECT 1 FROM orders WHERE customer_id = t.id) AS blocked
                        FROM customers t',
        'products'  => 'SELECT t.id, t.name AS label, t.deleted_at,
                               EXISTS (SELECT 1 FROM order_lines WHERE product_id = t.id)
                               OR EXISTS (SELECT 1 FROM stock_movements WHERE product_id = t.id) AS blocked
                        FROM products t',
    ];

    private const PURGE = [
        'orders'    => 'DELETE FROM orders WHERE id = ? AND deleted_at IS NOT NULL',
        'customers' => 'DELETE FROM customers WHERE id = ? AND deleted_at IS NOT NULL
                        AND NOT EXISTS (SELECT 1 FROM orders WHERE customer_id = customers.id)',
        'products'  => 'DELETE FROM products WHERE id = ? AND deleted_at IS NOT NULL
                        AND NOT EXISTS (SELECT 1 FROM order_lines WHERE product_id = products.id)
                        AND NOT EXISTS (SELECT 1 FROM stock_movements WHERE product_id = products.id)',
    ];

    public static function all(): array
    {
        $items = [];
        foreach (self::LIST as $type => $sql) {
            $items[$type] = Flight::db()->fetchAll(
                "$sql WHERE t.deleted_at IS NOT NULL ORDER BY t.deleted_at DESC, t.id DESC"
            );
        }

        return $items;
    }

    public static function find(string $type, int $id): mixed
    {
        if (!isset(self::LIST[$type])) {
            return null;
        }

        return Flight::db()->fetchRow(self::LIST[$type] . ' WHERE t.id = ? AND t.deleted_at IS NOT NULL', [$id]);
    }

    public static function purge(string $type, int $id): bool
    {
        if (!isset(self::PURGE[$type])) {
            return false;
        }

        return Flight::db()->runQuery(self::PURGE[$type], [$id])->rowCount() === 1;
    }
}
