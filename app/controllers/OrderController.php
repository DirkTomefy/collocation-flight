<?php

namespace App\controllers;

use App\models\OrderModel;
use Flight;

class OrderController
{
    private const PER_PAGE = 10;
    private const MAX_PAGE = 1000000;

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
