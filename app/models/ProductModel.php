<?php

namespace App\models;

use Flight;

class ProductModel
{
    private const MAX_WORDS = 5;

    public const SORTS = [
        'name'     => 'p.name COLLATE NOCASE',
        'price'    => 'p.price',
        'category' => 'c.name COLLATE NOCASE',
    ];

 
    public static function search(
        array $filters = [],
        string $sort = 'name',
        string $direction = 'asc',
        int $limit = 10,
        int $offset = 0
    ): array {
        [$where, $params] = self::where($filters);

        $total = (int) Flight::db()->fetchField(
            "SELECT COUNT(*)
             FROM products p
             JOIN categories c ON c.id = p.category_id
             $where",
            $params
        );

        $rows = Flight::db()->fetchAll(
            "SELECT p.id, p.name, p.price, p.available, p.category_id, c.name AS category_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             $where
             ORDER BY " . self::orderBy($sort, $direction) . "
             LIMIT CAST(? AS INTEGER) OFFSET CAST(? AS INTEGER)",
            [...$params, max(1, min($limit, 100)), max(0, $offset)]
        );

        return ['rows' => $rows, 'total' => $total];
    }

    private static function orderBy(string $sort, string $direction): string
    {
        $column = self::SORTS[$sort] ?? self::SORTS['name'];
        $way    = strtolower($direction) === 'desc' ? 'DESC' : 'ASC';

        return "$column $way, p.id $way";
    }

    private static function where(array $filters): array
    {
        $clauses = ['p.deleted_at IS NULL'];
        $params  = [];

        $categoryId = self::id($filters['category_id'] ?? null);
        if ($categoryId !== null) {
            $clauses[] = 'p.category_id = ?';
            $params[]  = $categoryId;
        }

        $keyword = trim((string) ($filters['keyword'] ?? ''));
        $words   = preg_split('/\s+/u', $keyword, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach (array_slice($words, 0, self::MAX_WORDS) as $word) {
        
            $clauses[] = "p.name LIKE ? ESCAPE '!'";
            $params[]  = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $word) . '%';
        }

        return ['WHERE ' . implode(' AND ', $clauses), $params];
    }

    private static function id(mixed $value): ?int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $id === false ? null : $id;
    }
        /** Catégories pour le filtre : id => nom */
    public static function categoryOptions(): array
    {
        return Flight::db()->fetchPairs('SELECT id, name FROM categories ORDER BY name COLLATE NOCASE');
    }
}