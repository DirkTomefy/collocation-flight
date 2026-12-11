<?php

namespace App\models;

use Flight;
use flight\util\Collection;

class CustomerModel
{
         private const MAX_WORDS = 8;
    public static function findAll(int $page = 1, int $perPage = 10, string $keyword = ''): array
    {
        $perPage = min(max(1, $perPage), 100);
        $offset  = (max(1, $page) - 1) * $perPage;
 
        [$where, $params] = self::where($keyword);
 
        $total = (int) Flight::db()->fetchField("SELECT COUNT(*) FROM customers $where", $params);
 
        $rows = Flight::db()->fetchAll(
            "SELECT id, name, phone, address, created_at, updated_at
             FROM customers
             $where
             ORDER BY name COLLATE NOCASE, id
             LIMIT CAST(? AS INTEGER) OFFSET CAST(? AS INTEGER)",
            [...$params, $perPage, $offset]
        );
 
        return ['rows' => $rows, 'total' => $total];
    }
    private static function where(string $keyword): array
    {
        $clauses = ['deleted_at IS NULL'];

        $words = preg_split('/\s+/u', trim($keyword), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $words = array_slice($words, 0, self::MAX_WORDS);

        $params = [];
        foreach ($words as $word) {
            // '!' sert d'échappement : % et _ saisis par l'utilisateur sont traités comme du texte
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $word) . '%';

            $clauses[] = "(name LIKE ? ESCAPE '!' OR phone LIKE ? ESCAPE '!' OR address LIKE ? ESCAPE '!')";
            array_push($params, $like, $like, $like);
        }

        return ['WHERE ' . implode(' AND ', $clauses), $params];
    }
        public static function findById(int $id): ?array
    {
        $row = Flight::db()->fetchRow(
            'SELECT c.id, c.name, c.phone, c.address, c.created_at, c.updated_at,
                    COALESCE(v.orders_count, 0) AS orders_count
             FROM customers c
             LEFT JOIN customer_order_counts v ON v.customer_id = c.id
             WHERE c.id = ? AND c.deleted_at IS NULL',
            [$id]
        );

        if ($row === null || count($row) === 0) {
            return null;
        }

        return $row instanceof Collection ? $row->getData() : (array) $row;
    }
       public static function insert(string $name, ?string $phone = null, ?string $address = null): int
    {
        return (int) Flight::db()->insert('customers', self::data($name, $phone, $address));
    }

   
public static function update(int $id, string $name, ?string $phone = null, ?string $address = null): void
    {
        Flight::db()->update(
            'customers',
            self::data($name, $phone, $address) + ['updated_at' => gmdate('Y-m-d H:i:s')],
            'id = ? AND deleted_at IS NULL',
            [$id]
        );
    }    

    private static function data(string $name, ?string $phone, ?string $address): array
    {
        $name = trim($name);

        if ($name === '' || mb_strlen($name) > 80) {
            throw new \InvalidArgumentException('Le nom est obligatoire (80 caractères maximum).');
        }

        return [
            'name'    => $name,
            'phone'   => self::nullable($phone),
            'address' => self::nullable($address),
        ];
    }

    private static function nullable(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
    public static function delete(int $id): bool
    {
        $statement = Flight::db()->runQuery(
            'UPDATE customers SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL',
            [$id]
        );

        return $statement->rowCount() === 1;
    }
    

}