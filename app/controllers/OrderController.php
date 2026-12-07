<?php

namespace App\controllers;

use App\models\OrderModel;
use Flight;
use InvalidArgumentException;

class OrderController
{
    private const PER_PAGE = 10;
    private const MAX_PAGE = 1000000;
    private const MAX_LINES = 50;
    private const MAX_QUANTITY = 1000;

    public function index(): void
    {
        $filters = $this->filters();
        $sort = array_key_exists(query('sort'), OrderModel::SORTS) ? query('sort') : 'date';
        $direction = query('direction') === 'asc' ? 'asc' : 'desc';

        $page = $this->requestedPage();
        $result = $this->search($filters, $sort, $direction, $page);
        $pages = max(1, (int) ceil($result['total'] / self::PER_PAGE));

        if ($page > $pages) {
            $page = $pages;
            $result = $this->search($filters, $sort, $direction, $page);
        }

        view('orders/index', [
            'orders'     => $result['rows'],
            'total'      => $result['total'],
            'page'       => $page,
            'pages'      => $pages,
            'filters'    => $filters,
            'sort'       => $sort,
            'direction'  => $direction,
            'statuses'   => OrderModel::STATUSES,
            'customers'  => OrderModel::customerOptions(),
            'breadcrumb' => $this->breadcrumb(),
        ]);
    }

    public function show(string $id): void
    {
        $orderId = OrderModel::id($id);
        $order = $orderId === null ? null : OrderModel::findWithLines($orderId);

        if ($order === null) {
            Flight::notFound();
            return;
        }

        view('orders/show', [
            'order'      => $order,
            'breadcrumb' => [
                ['label' => 'Accueil', 'url' => '/'],
                ['label' => 'Commandes', 'url' => '/orders'],
                ['label' => 'Commande n° ' . $order['id'], 'url' => null],
            ],
        ]);
    }

    public function store(): void
    {
        $customerId = OrderModel::id(input('customer_id'));
        $lines = $this->submittedLines();
        $errors = $this->validate($customerId, $lines);

        if ($errors === []) {
            try {
                $orderId = OrderModel::insert($customerId, (int) $_SESSION['user_id'], $lines);
                Flight::redirect('/orders/' . $orderId);
                return;
            } catch (InvalidArgumentException $e) {
                $errors['lines'] = $e->getMessage();
            }
        }

        Flight::response()->status(422);
        view('orders/form', ['errors' => $errors]);
    }

    private function submittedLines(): array
    {
        $lines = Flight::request()->data['lines'] ?? [];
        if ($lines instanceof \flight\util\Collection) {
            $lines = $lines->getData();
        }

        return is_array($lines) ? array_values(array_filter($lines, [$this, 'isFilled'])) : [];
    }

    private function isFilled(mixed $line): bool
    {
        return is_array($line) && (($line['product_id'] ?? '') !== '' || ($line['quantity'] ?? '') !== '');
    }

    private function validate(?int $customerId, array $lines): array
    {
        $errors = [];

        if ($customerId === null || !isset(OrderModel::customerOptions()[$customerId])) {
            $errors['customer_id'] = 'Choisissez un colocataire.';
        }

        $error = $this->linesError($lines);
        if ($error !== null) {
            $errors['lines'] = $error;
        }

        return $errors;
    }

    private function linesError(array $lines): ?string
    {
        if ($lines === []) {
            return 'Ajoutez au moins une ligne.';
        }
        if (count($lines) > self::MAX_LINES) {
            return 'Une commande a au plus ' . self::MAX_LINES . ' lignes.';
        }

        foreach ($lines as $line) {
            if (OrderModel::id($line['product_id'] ?? null) === null) {
                return 'Choisissez un produit sur chaque ligne.';
            }
            $quantity = OrderModel::id($line['quantity'] ?? null);
            if ($quantity === null || $quantity > self::MAX_QUANTITY) {
                return 'La quantité doit être un entier entre 1 et ' . self::MAX_QUANTITY . '.';
            }
        }

        return null;
    }

    private function filters(): array
    {
        return [
            'status'      => OrderModel::status(query('status')) ?? '',
            'customer_id' => OrderModel::id(query('customer_id')) ?? '',
            'date_from'   => OrderModel::date(query('date_from')) ?? '',
            'date_to'     => OrderModel::date(query('date_to')) ?? '',
        ];
    }

    private function requestedPage(): int
    {
        $page = OrderModel::id(query('page')) ?? 1;

        return min($page, self::MAX_PAGE);
    }

    private function search(array $filters, string $sort, string $direction, int $page): array
    {
        return OrderModel::search($filters, $sort, $direction, self::PER_PAGE, ($page - 1) * self::PER_PAGE);
    }

    private function breadcrumb(): array
    {
        return [
            ['label' => 'Accueil', 'url' => '/'],
            ['label' => 'Commandes', 'url' => null],
        ];
    }
}
