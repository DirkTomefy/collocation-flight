<?php

namespace App\models;

use Flight;

class TrashModel
{
    private const PURGE = [
        'orders'    => 'DELETE FROM orders WHERE id = ? AND deleted_at IS NOT NULL',
        'customers' => 'DELETE FROM customers WHERE id = ? AND deleted_at IS NOT NULL
                        AND NOT EXISTS (SELECT 1 FROM orders WHERE customer_id = customers.id)',
        'products'  => 'DELETE FROM products WHERE id = ? AND deleted_at IS NOT NULL
                        AND NOT EXISTS (SELECT 1 FROM order_lines WHERE product_id = products.id)',
    ];

    public static function contains(string $type, int $id): bool
    {
        if (!isset(self::PURGE[$type])) {
            return false;
        }

        return Flight::db()->fetchRow("SELECT id FROM $type WHERE id = ? AND deleted_at IS NOT NULL", [$id]) !== null;
    }

    public static function purge(string $type, int $id): bool
    {
        if (!isset(self::PURGE[$type])) {
            return false;
        }

        return Flight::db()->runQuery(self::PURGE[$type], [$id])->rowCount() === 1;
    }
}
