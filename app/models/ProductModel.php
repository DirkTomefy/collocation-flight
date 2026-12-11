<?php

namespace App\models;

use Flight;
use InvalidArgumentException;
use PDOException;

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
    public static function categories(): array
    {
        return Flight::db()->fetchAll(
            'SELECT c.id, c.name, COUNT(p.id) AS products_count
             FROM categories c
             LEFT JOIN products p ON p.category_id = c.id
             GROUP BY c.id, c.name
             ORDER BY c.name COLLATE NOCASE'
        );
    }

    private static function validate(?string $name, int $categoryId, int $price, int $stock): void
    {
        if ($name !== null) {
            $length = mb_strlen(trim($name));
            if ($length === 0 || $length > 100) {
                throw new InvalidArgumentException('Le nom est obligatoire (100 caractères maximum).');
            }
        }

        if ($price <= 0) {
            throw new InvalidArgumentException('Le prix doit être supérieur à 0.');
        }

        if ($stock < 0) {
            throw new InvalidArgumentException('Le stock ne peut pas être négatif.');
        }

        if ((int) Flight::db()->fetchField('SELECT COUNT(*) FROM categories WHERE id = ?', [$categoryId]) === 0) {
            throw new InvalidArgumentException('Catégorie inconnue.');
        }
    }
    public static function insert(string $name, int $categoryId, int $price, int $stock, ?int $userId = null): int
    {
        self::validate($name, $categoryId, $price, $stock);

        try {
            return Flight::db()->transaction(function ($db) use ($name, $categoryId, $price, $stock, $userId) {
                $id = (int) $db->insert('products', [
                    'name'        => trim($name),
                    'category_id' => $categoryId,
                    'price'       => $price,
                    'stock'       => $stock,
                ]);

                if ($stock > 0) {
                    StockMovementModel::record($id, $stock, 0, $stock, $userId, 'Stock initial');
                }

                return $id;
            });
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new InvalidArgumentException('Ce nom de produit existe déjà.');
            }
            throw $e;
        }
    }

        public static function update(
        int $id,
        int $categoryId,
        int $price,
        int $stock,
        ?int $userId = null,
        string $reason = 'Modification manuelle'
    ): bool {
        self::validate(null, $categoryId, $price, $stock);

        return Flight::db()->transaction(function ($db) use ($id, $categoryId, $price, $stock, $userId, $reason) {
            $current = $db->fetchRow('SELECT stock FROM products WHERE id = ? AND deleted_at IS NULL', [$id]);

            if ($current === null || count($current) === 0) {
                return false;
            }

            $before = (int) $current['stock'];

            $db->runQuery(
                'UPDATE products SET category_id = ?, price = ?, stock = ? WHERE id = ?',
                [$categoryId, $price, $stock, $id]
            );

            if ($stock !== $before) {
                StockMovementModel::record($id, $stock - $before, $before, $stock, $userId, $reason);
            }

            return true;
        });
    }
    public static function isOrdered(int $id): bool
    {
        return Flight::db()->fetchRow('SELECT id FROM order_lines WHERE product_id = ?', [$id]) !== null;
    }

    public static function delete(int $id): bool
    {
        $statement = Flight::db()->runQuery(
            'UPDATE products SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL
             AND NOT EXISTS (SELECT 1 FROM order_lines WHERE product_id = products.id)',
            [$id]
        );

        return $statement->rowCount() === 1;
    }

       public static function findById(int $id): ?array
    {
        $row = Flight::db()->fetchRow(
            'SELECT p.id, p.name, p.category_id, p.price, p.stock, p.available, c.name AS category_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE p.id = ? AND p.deleted_at IS NULL',
            [$id]
        );

        if ($row === null || count($row) === 0) {
            return null;
        }

        return $row instanceof \flight\util\Collection ? $row->getData() : (array) $row;
    }
}