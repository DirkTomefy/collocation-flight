<?php

namespace App\controllers;

use App\models\AuditModel;
use App\middlewares\AuthMiddleware;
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
            'order'             => $order,
            'statuses'          => array_diff(OrderModel::TRANSITIONS[$order['status']], ['cancelled']),
            'can_cancel'        => AuthMiddleware::currentRole() !== 'user' && $this->isCancellable($order['status']),
            'can_change_status' => $this->canChangeStatus((int) $order['user_id']),
            'can_edit'          => $order['status'] === 'draft' && $this->canChangeStatus((int) $order['user_id']),
            'can_delete'        => AuthMiddleware::currentRole() !== 'user',
            'breadcrumb' => [
                ['label' => 'Accueil', 'url' => '/'],
                ['label' => 'Commandes', 'url' => '/orders'],
                ['label' => 'Commande n° ' . $order['id'], 'url' => null],
            ],
        ]);
    }

    public function create(): void
    {
        $this->renderForm('', [], []);
    }

    public function store(): void
    {
        if (already_sent()) {
            return;
        }

        $customerId = OrderModel::id(input('customer_id'));
        $lines = $this->submittedLines();
        $errors = $this->validate($customerId, $lines);

        if ($errors === []) {
            try {
                $orderId = OrderModel::insert($customerId, (int) $_SESSION['user_id'], $lines);
                mark_sent('/orders/' . $orderId);
                flash('success', 'Commande n° ' . $orderId . ' enregistrée.');
                Flight::redirect('/orders/' . $orderId);
                return;
            } catch (InvalidArgumentException $e) {
                $errors['lines'] = $e->getMessage();
            }
        }

        Flight::response()->status(422);
        $this->renderForm(input('customer_id'), $lines, $errors);
    }

    public function edit(string $id): void
    {
        $order = $this->editableOrder($id);
        $lines = array_map(fn ($line) => [
            'product_id' => (string) $line['product_id'],
            'quantity'   => (string) $line['quantity'],
        ], $order['lines']);

        $this->renderForm((string) $order['customer_id'], $lines, [], $order);
    }

    public function update(string $id): void
    {
        $order = $this->editableOrder($id);
        $lines = $this->submittedLines();
        $errors = $this->validate((int) $order['customer_id'], $lines, $order);

        if ($errors === []) {
            try {
                OrderModel::updateLines((int) $order['id'], $lines);
                flash('success', 'Commande n° ' . $order['id'] . ' modifiée.');
                Flight::redirect('/orders/' . $order['id']);
                return;
            } catch (InvalidArgumentException $e) {
                $errors['lines'] = $e->getMessage();
            }
        }

        Flight::response()->status(422);
        $this->renderForm((string) $order['customer_id'], $lines, $errors, $order);
    }

    public function updateStatus(string $id): void
    {
        $orderId = OrderModel::id($id);
        $ownerId = $orderId === null ? null : OrderModel::findOwnerId($orderId);

        if ($ownerId === null) {
            Flight::notFound();
            return;
        }

        if (!$this->canChangeStatus($ownerId)) {
            Flight::halt(403, twig()->render('errors/403.twig', [
                'message' => 'Vous ne pouvez changer que vos commandes.',
            ]));
        }

        $status = OrderModel::status(input('status'));
        if ($status === null) {
            $this->reject($orderId, 'Statut inconnu.');
        }

        if ($status === 'cancelled' || !OrderModel::updateStatus($orderId, OrderModel::findStatus($orderId), $status)) {
            $this->reject($orderId, 'Changement de statut non autorisé.');
        }

        flash('success', 'Statut de la commande modifié.');
        Flight::redirect('/orders/' . $orderId);
    }

    public function confirmCancel(string $id): void
    {
        $order = $this->cancellableOrder($id);

        view('orders/cancel', [
            'order'      => $order,
            'breadcrumb' => [
                ['label' => 'Accueil', 'url' => '/'],
                ['label' => 'Commandes', 'url' => '/orders'],
                ['label' => 'Commande n° ' . $order['id'], 'url' => '/orders/' . $order['id']],
                ['label' => 'Annuler', 'url' => null],
            ],
        ]);
    }

    public function cancel(string $id): void
    {
        $order = $this->cancellableOrder($id);

        if (!OrderModel::updateStatus((int) $order['id'], $order['status'], 'cancelled')) {
            $this->reject((int) $order['id'], 'Cette commande ne peut plus être annulée.');
        }

        flash('success', 'Commande n° ' . $order['id'] . ' annulée.');
        Flight::redirect('/orders/' . $order['id']);
    }

    public function confirmDelete(string $id): void
    {
        $orderId = OrderModel::id($id);
        $order = $orderId === null ? null : OrderModel::findWithLines($orderId);

        if ($order === null) {
            Flight::notFound();
            return;
        }

        view('orders/delete', [
            'order'      => $order,
            'breadcrumb' => [
                ['label' => 'Accueil', 'url' => '/'],
                ['label' => 'Commandes', 'url' => '/orders'],
                ['label' => 'Commande n° ' . $order['id'], 'url' => '/orders/' . $order['id']],
                ['label' => 'Supprimer', 'url' => null],
            ],
        ]);
    }

    public function destroy(string $id): void
    {
        $orderId = OrderModel::id($id);

        if ($orderId === null || OrderModel::findOwnerId($orderId) === null) {
            Flight::notFound();
            return;
        }

        OrderModel::delete($orderId);
        AuditModel::record('soft_delete', (int) $_SESSION['user_id'], 'orders', $orderId);
        flash('success', 'Commande n° ' . $orderId . ' supprimée.');
        Flight::redirect('/orders');
    }

    private function cancellableOrder(string $id): array
    {
        $orderId = OrderModel::id($id);
        $order = $orderId === null ? null : OrderModel::findWithLines($orderId);

        if ($order === null) {
            Flight::halt(404, twig()->render('errors/404.twig'));
        }

        if (!$this->isCancellable($order['status'])) {
            $this->reject($orderId, 'Cette commande ne peut plus être annulée.');
        }

        return $order;
    }

    private function reject(int $orderId, string $message): void
    {
        flash('error', $message);
        Flight::response()->header('Location', '/orders/' . $orderId);
        Flight::halt(303);
    }

    private function isCancellable(string $status): bool
    {
        return in_array('cancelled', OrderModel::TRANSITIONS[$status], true);
    }

    private function editableOrder(string $id): array
    {
        $orderId = OrderModel::id($id);
        $order = $orderId === null ? null : OrderModel::findWithLines($orderId);

        if ($order === null) {
            Flight::halt(404, twig()->render('errors/404.twig'));
        }

        if (!$this->canChangeStatus((int) $order['user_id'])) {
            Flight::halt(403, twig()->render('errors/403.twig', [
                'message' => 'Vous ne pouvez modifier que vos commandes.',
            ]));
        }

        if ($order['status'] !== 'draft') {
            $this->reject($orderId, 'Seule une commande en brouillon peut être modifiée.');
        }

        return $order;
    }

    private function canChangeStatus(int $ownerId): bool
    {
        return AuthMiddleware::currentRole() !== 'user' || $ownerId === (int) $_SESSION['user_id'];
    }

    private function renderForm(string $customerId, array $lines, array $errors, ?array $order = null): void
    {
        $products = OrderModel::productOptions(array_column($order['lines'] ?? [], 'product_id'));
        foreach ($order['lines'] ?? [] as $line) {
            $products[$line['product_id']]['price'] = $line['unit_price'];
        }

        view('orders/form', [
            'order'        => $order,
            'customers'    => OrderModel::customerOptions($order['customer_id'] ?? null),
            'products'     => $products,
            'customer_id'  => $customerId,
            'lines'        => array_pad($lines, 3, ['product_id' => '', 'quantity' => '']),
            'errors'       => $errors,
            'total'        => $this->estimate($lines, $products),
            'max_quantity' => self::MAX_QUANTITY,
            'breadcrumb'   => $this->formBreadcrumb($order),
        ]);
    }

    private function formBreadcrumb(?array $order): array
    {
        $trail = [
            ['label' => 'Accueil', 'url' => '/'],
            ['label' => 'Commandes', 'url' => '/orders'],
        ];

        if ($order === null) {
            return [...$trail, ['label' => 'Nouvelle commande', 'url' => null]];
        }

        return [
            ...$trail,
            ['label' => 'Commande n° ' . $order['id'], 'url' => '/orders/' . $order['id']],
            ['label' => 'Modifier', 'url' => null],
        ];
    }

    private function estimate(array $lines, array $products): int
    {
        $total = 0;
        foreach ($lines as $line) {
            $productId = OrderModel::id($line['product_id']);
            $quantity = OrderModel::id($line['quantity']);

            if (isset($products[$productId]) && $quantity !== null && $quantity <= self::MAX_QUANTITY) {
                $total += $products[$productId]['price'] * $quantity;
            }
        }

        return $total;
    }

    private function submittedLines(): array
    {
        $lines = Flight::request()->data['lines'] ?? [];
        if ($lines instanceof \flight\util\Collection) {
            $lines = $lines->getData();
        }
        if (!is_array($lines)) {
            return [];
        }

        $lines = array_map([$this, 'cleanLine'], array_values($lines));

        return array_values(array_filter($lines, fn ($line) => $line['product_id'] . $line['quantity'] !== ''));
    }

    private function cleanLine(mixed $line): array
    {
        $clean = [];
        foreach (['product_id', 'quantity'] as $key) {
            $value = is_array($line) ? ($line[$key] ?? '') : '';
            $clean[$key] = is_string($value) ? $value : '?';
        }

        return $clean;
    }

    private function validate(?int $customerId, array $lines, ?array $order = null): array
    {
        $errors = [];

        if ($customerId === null || !isset(OrderModel::customerOptions($order['customer_id'] ?? null)[$customerId])) {
            $errors['customer_id'] = 'Choisissez un colocataire.';
        }

        if ($lines === []) {
            $errors['lines'] = 'Ajoutez au moins une ligne.';
        } elseif (count($lines) > self::MAX_LINES) {
            $errors['lines'] = 'Une commande a au plus ' . self::MAX_LINES . ' lignes.';
        }

        $products = OrderModel::productOptions(array_column($order['lines'] ?? [], 'product_id'));
        foreach ($lines as $index => $line) {
            $lineErrors = $this->lineErrors($line, $products);
            if ($lineErrors !== []) {
                $errors['line'][$index] = $lineErrors;
            }
        }

        return $errors;
    }

    private function lineErrors(array $line, array $products): array
    {
        $errors = [];
        $productId = OrderModel::id($line['product_id']);
        $quantity = OrderModel::id($line['quantity']);

        if ($productId === null) {
            $errors['product_id'] = 'Choisissez un produit.';
        } elseif (!isset($products[$productId])) {
            $errors['product_id'] = 'Produit inconnu.';
        }

        if ($quantity === null || $quantity > self::MAX_QUANTITY) {
            $errors['quantity'] = 'La quantité doit être un entier entre 1 et ' . self::MAX_QUANTITY . '.';
        }

        return $errors;
    }

    private function filters(): array
    {
        return [
            'q'           => OrderModel::term(query('q')) ?? '',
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
