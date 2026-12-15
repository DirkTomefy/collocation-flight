<?php

namespace App\models;

use DateTime;
use DateTimeImmutable;
use Flight;
use InvalidArgumentException;

class OrderModel
{
    public const STATUSES = ['draft', 'validated', 'delivered', 'cancelled'];

    public const TRANSITIONS = [
        'draft' => ['validated', 'cancelled'],
        'validated' => ['delivered', 'cancelled'],
        'delivered' => [],
        'cancelled' => [],
    ];

    public const SORTS = [
        'date' => 'o.created_at',
        'customer' => 'c.name COLLATE NOCASE',
        'status' => 'o.status',
        'total' => 'total',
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
            'rows' => self::rows($where, $params, self::orderBy($sort, $direction), $limit, $offset),
            'total' => self::count($where, $params),
        ];
    }
    public static function lister(?string $statut = null, ?int $limite = null, int $decalage = 0): array
    {
        $sql = 'SELECT * FROM orders';
        $params = [];

        if ($statut !== null) {
            $sql .= ' WHERE status = ?';
            $params[] = $statut;
        }

        $sql .= ' ORDER BY id';

        if ($limite !== null) {
            $sql .= ' LIMIT CAST(? AS INTEGER) OFFSET CAST(? AS INTEGER)';
            array_push($params, max(1, $limite), max(0, $decalage));
        }

        return Flight::db()->fetchAll($sql, $params);
    }

    public static function compter(?string $statut = null): int
    {
        if ($statut === null) {
            return (int) Flight::db()->fetchField('SELECT COUNT(*) FROM orders');
        }

        return (int) Flight::db()->fetchField('SELECT COUNT(*) FROM orders WHERE status = ?', [$statut]);
    }


    public static function findById(int $id): ?array
    {
        $row = Flight::db()->fetchRow(
            'SELECT * FROM orders WHERE id = ?',
            [$id]
        );

        return $row?->getData();
    }

    public static function findWithLines(int $id): ?array
    {
        $rows = Flight::db()->fetchAll(
            'SELECT o.id, o.customer_id, o.user_id, o.status, o.created_at, o.updated_at,
                    c.name AS customer_name, u.name AS user_name,
                    l.id AS line_id, l.product_id, l.quantity, l.unit_price,
                    p.name AS product_name
             FROM orders o
             JOIN customers c ON c.id = o.customer_id
             JOIN users u ON u.id = o.user_id
             LEFT JOIN order_lines l ON l.order_id = o.id
             LEFT JOIN products p ON p.id = l.product_id
             WHERE o.id = ? AND o.deleted_at IS NULL
             ORDER BY l.id',
            [$id]
        );

        return $rows ? self::assemble($rows) : null;
    }
    public static function valider(array $data): array
    {
        $erreurs = [];

        // Vérification du client
        if (empty($data['client'])) {
            $erreurs['client'] = 'Client obligatoire';
        }

        // Vérification du montant
        if (!isset($data['montant']) || !is_numeric($data['montant']) || $data['montant'] < 0) {
            $erreurs['montant'] = 'Montant positif attendu';
        }
        // Vérification du statut
        if (empty($data['status'])) {
            $erreurs['status'] = 'Statut obligatoire';
        } elseif (!in_array($data['status'], self::STATUSES, true)) {
            $erreurs['status'] = 'Statut invalide. Valeurs autorisées : ' . implode(', ', self::STATUSES);
        }
        // Vérification de la date (AAAA-MM-JJ)
        if (empty($data['date'])) {
            $erreurs['date'] = 'Date obligatoire';
        } else {
            $date = DateTime::createFromFormat('!Y-m-d', $data['date']);
            if (!$date || $date->format('Y-m-d') !== $data['date']) {
                $erreurs['date'] = 'Date invalide. Format attendu : AAAA-MM-JJ';
            }
        }

        return $erreurs;
    }
    private static function assemble(array $rows): array
    {
        $order = [];
        foreach (['id', 'customer_id', 'user_id', 'status', 'created_at', 'updated_at', 'customer_name', 'user_name'] as $key) {
            $order[$key] = $rows[0][$key];
        }

        $order['lines'] = [];
        foreach ($rows as $row) {
            if ($row['line_id'] !== null) {
                $order['lines'][] = self::line($row);
            }
        }
        $order['total'] = array_sum(array_column($order['lines'], 'amount'));

        return $order;
    }

    private static function line(mixed $row): array
    {
        return [
            'id' => (int) $row['line_id'],
            'product_id' => (int) $row['product_id'],
            'product_name' => $row['product_name'],
            'quantity' => (int) $row['quantity'],
            'unit_price' => (int) $row['unit_price'],
            'amount' => (int) $row['quantity'] * (int) $row['unit_price'],
        ];
    }

    public static function insert(int $customerId, int $userId, array $lines): int
    {
        if ($lines === []) {
            throw new InvalidArgumentException('Une commande a au moins une ligne.');
        }

        return Flight::db()->transaction(function ($db) use ($customerId, $userId, $lines) {
            $orderId = (int) $db->insert('orders', ['customer_id' => $customerId, 'user_id' => $userId]);

            foreach ($lines as $line) {
                self::insertLine($orderId, $line);
            }

            return $orderId;
        });
    }
    public static function creer(array $data): int
    {
        $id = Flight::db()->insert('orders', $data);

        return (int) $id;
    }

    public static function modifier(int $id, array $data): bool
    {
        $affected = Flight::db()->update(
            'orders',
            $data,
            'id = ?',
            [$id]
        );

        return $affected > 0;
    }

    public static function supprimer(int $id): bool
    {
        $affected = Flight::db()->delete(
            'orders',
            'id = ?',
            [$id]
        );

        return $affected > 0;
    }

    public static function updateLines(int $orderId, array $lines): void
    {
        if ($lines === []) {
            throw new InvalidArgumentException('Une commande a au moins une ligne.');
        }

        Flight::db()->transaction(function ($db) use ($orderId, $lines) {
            $data = ['updated_at' => gmdate('Y-m-d H:i:s')];

            $draft = 'id = ? AND status = ? AND deleted_at IS NULL';

            if ($db->update('orders', $data, $draft, [$orderId, 'draft']) !== 1) {
                throw new InvalidArgumentException('Cette commande ne peut plus être modifiée.');
            }

            $prices = self::copiedPrices($orderId);
            $db->delete('order_lines', 'order_id = ?', [$orderId]);

            foreach ($lines as $line) {
                self::insertLine($orderId, $line, self::takePrice($prices, $line));
            }
        });
    }

    private static function copiedPrices(int $orderId): array
    {
        $prices = [];
        $sql = 'SELECT product_id, unit_price FROM order_lines WHERE order_id = ? ORDER BY id';

        foreach (Flight::db()->fetchAll($sql, [$orderId]) as $row) {
            $prices[(int) $row['product_id']][] = (int) $row['unit_price'];
        }

        return $prices;
    }

    private static function takePrice(array &$prices, mixed $line): ?int
    {
        $productId = self::id($line['product_id'] ?? null);

        if (!isset($prices[$productId])) {
            return null;
        }

        return count($prices[$productId]) > 1 ? array_shift($prices[$productId]) : $prices[$productId][0];
    }

    private static function insertLine(int $orderId, mixed $line, ?int $unitPrice = null): void
    {
        $productId = self::id($line['product_id'] ?? null);
        $quantity = self::id($line['quantity'] ?? null);

        if ($productId === null || $quantity === null) {
            throw new InvalidArgumentException('Produit ou quantité invalide.');
        }

        $statement = Flight::db()->runQuery(
            'INSERT INTO order_lines (order_id, product_id, quantity, unit_price)
             SELECT ?, id, ?, COALESCE(CAST(? AS INTEGER), price) FROM products
             WHERE id = ? AND (deleted_at IS NULL OR ? IS NOT NULL)',
            [$orderId, $quantity, $unitPrice, $productId, $unitPrice]
        );

        if ($statement->rowCount() !== 1) {
            throw new InvalidArgumentException('Produit inconnu.');
        }
    }

    public static function findStatus(int $id): ?string
    {
        $row = Flight::db()->fetchRow('SELECT status FROM orders WHERE id = ? AND deleted_at IS NULL', [$id]);

        return $row === null ? null : $row['status'];
    }

    public static function findOwnerId(int $id): ?int
    {
        $row = Flight::db()->fetchRow('SELECT user_id FROM orders WHERE id = ? AND deleted_at IS NULL', [$id]);

        return $row === null ? null : (int) $row['user_id'];
    }

    public static function updateStatus(int $id, string $from, string $to): bool
    {
        if (!in_array($to, self::TRANSITIONS[$from] ?? [], true)) {
            return false;
        }

        $data = ['status' => $to, 'updated_at' => gmdate('Y-m-d H:i:s')];

        $current = 'id = ? AND status = ? AND deleted_at IS NULL';

        return Flight::db()->update('orders', $data, $current, [$id, $from]) === 1;
    }

    public static function delete(int $id): void
    {
        $data = ['deleted_at' => gmdate('Y-m-d H:i:s')];

        Flight::db()->update('orders', $data, 'id = ? AND deleted_at IS NULL', [$id]);
    }

    public static function productOptions(array $keep = []): array
    {
        $where = 'deleted_at IS NULL';
        if ($keep !== []) {
            $where .= ' OR id IN (' . implode(',', array_fill(0, count($keep), '?')) . ')';
        }
        $sql = "SELECT id, name, price FROM products WHERE $where ORDER BY name COLLATE NOCASE";

        $options = [];
        foreach (Flight::db()->fetchAll($sql, array_values($keep)) as $row) {
            $options[(int) $row['id']] = ['name' => $row['name'], 'price' => (int) $row['price']];
        }

        return $options;
    }

    public static function customerOptions(?int $keep = null): array
    {
        return Flight::db()->fetchPairs(
            'SELECT id, name FROM customers WHERE deleted_at IS NULL OR id = ? ORDER BY name COLLATE NOCASE',
            [$keep]
        );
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
        $way = strtolower($direction) === 'asc' ? 'ASC' : 'DESC';

        return "$column $way, o.id $way";
    }

    public static function where(array $filters): array
    {
        $values = [
            'o.status = ?' => self::status($filters['status'] ?? null),
            'o.customer_id = ?' => self::id($filters['customer_id'] ?? null),
            'o.created_at >= ?' => self::date($filters['date_from'] ?? null),
            "o.created_at < date(?, '+1 day')" => self::date($filters['date_to'] ?? null),
        ];
        $values = array_filter($values, fn($value) => $value !== null);

        $conditions = ['o.deleted_at IS NULL', ...array_keys($values)];
        $params = array_values($values);
        $term = self::term($filters['q'] ?? null);

        if ($term !== null) {
            $conditions[] = "(o.id = ? OR o.customer_id IN (SELECT id FROM customers WHERE name LIKE ? ESCAPE '!'))";
            array_push($params, $term, '%' . strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%');
        }

        return ['WHERE ' . implode(' AND ', $conditions), $params];
    }

    public static function term(mixed $value): ?string
    {
        $term = is_string($value) ? mb_substr(trim($value), 0, 100) : '';

        return $term === '' ? null : $term;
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
