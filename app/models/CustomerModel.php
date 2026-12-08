<?php

namespace App\models;

use Flight;

class CustomerModel
{
  
    public static function findAll(int $page = 1, int $perPage = 10): array
    {
        $perPage = min(max(1, $perPage), 100);
        $offset  = (max(1, $page) - 1) * $perPage;

        $total = (int) Flight::db()->fetchField('SELECT COUNT(*) FROM customers', []);

        $rows = Flight::db()->fetchAll(
            'SELECT id, name, phone, address, created_at, updated_at
             FROM customers
             ORDER BY name COLLATE NOCASE, id
             LIMIT CAST(? AS INTEGER) OFFSET CAST(? AS INTEGER)',
            [$perPage, $offset]
        );

        return ['rows' => $rows, 'total' => $total];
    }
}