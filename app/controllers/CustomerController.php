<?php

namespace App\controllers;

use App\models\AuditModel;
use App\models\CustomerModel;
use Flight;

class CustomerController
{
    private const PER_PAGE    = 10;
    private const MAX_PAGE    = 1000000;
    private const MAX_KEYWORD = 100;

    public function index(): void
    {
        $keyword = $this->keyword();
        $page    = min(max(1, (int) query('page')), self::MAX_PAGE);
        $result  = CustomerModel::findAll($page, self::PER_PAGE, $keyword);
        $pages   = max(1, (int) ceil($result['total'] / self::PER_PAGE));

        if ($page > $pages) {
            $page   = $pages;
            $result = CustomerModel::findAll($page, self::PER_PAGE, $keyword);
        }

        view('customers/index', [
            'customers'  => $result['rows'],
            'total'      => $result['total'],
            'keyword'    => $keyword,
            'page'       => $page,
            'pages'      => $pages,
            'params'     => $keyword === '' ? [] : ['q' => $keyword],
            'breadcrumb' => [
                ['label' => 'Accueil', 'url' => '/'],
                ['label' => 'Clients', 'url' => null],
            ],
        ]);
    }
    public function show(string $id): void
    {
        $customer = CustomerModel::findById((int) $id);

        if ($customer === null) {
            Flight::notFound();
            return;
        }

        view('customers/show', [
            'customer'   => $customer,
            'breadcrumb' => [
                ['label' => 'Accueil', 'url' => '/'],
                ['label' => 'Clients', 'url' => '/customers'],
                ['label' => $customer['name'], 'url' => null],
            ],
        ]);
    }
    private function keyword(): string
    {
        return mb_substr(trim(query('q')), 0, self::MAX_KEYWORD);
    }


    public function create(): void
    {
        $this->renderForm(null, [], []);
    }

    public function store(): void
    {
        if (already_sent()) {
            return;
        }

        $data   = $this->submitted();
        $errors = $this->validate($data);

        if ($errors !== []) {
            Flight::response()->status(422);
            $this->renderForm(null, $data, $errors);
            return;
        }

        $id = CustomerModel::insert($data['name'], $data['phone'], $data['address']);

        mark_sent('/customers/' . $id);
        flash('success', 'Client enregistré.');
        Flight::redirect('/customers/' . $id);
    }

    public function edit(string $id): void
    {
        $customer = CustomerModel::findById((int) $id);

        if ($customer === null) {
            Flight::notFound();
            return;
        }

        $this->renderForm($customer, $customer, []);
    }

    public function update(string $id): void
    {
        $customerId = (int) $id;
        $customer   = CustomerModel::findById($customerId);

        if ($customer === null) {
            Flight::notFound();
            return;
        }

        $data   = $this->submitted();
        $errors = $this->validate($data);

        if ($errors !== []) {
            Flight::response()->status(422);
            $this->renderForm($customer, $data, $errors);
            return;
        }

        CustomerModel::update($customerId, $data['name'], $data['phone'], $data['address']);

        flash('success', 'Client modifié.');
        Flight::redirect('/customers/' . $customerId);
    }


    private function renderForm(?array $customer, array $values, array $errors): void
    {
        $breadcrumb = [
            ['label' => 'Accueil', 'url' => '/'],
            ['label' => 'Clients', 'url' => '/customers'],
        ];

        if ($customer === null) {
            $breadcrumb[] = ['label' => 'Nouveau client', 'url' => null];
        } else {
            $breadcrumb[] = ['label' => $customer['name'], 'url' => '/customers/' . $customer['id']];
            $breadcrumb[] = ['label' => 'Modifier', 'url' => null];
        }

        view('customers/form', [
            'customer'   => $customer,
            'values'     => $values + ['name' => '', 'phone' => '', 'address' => ''],
            'errors'     => $errors,
            'breadcrumb' => $breadcrumb,
        ]);
    }

    private function submitted(): array
    {
        return [
            'name'    => input('name'),
            'phone'   => input('phone'),
            'address' => input('address'),
        ];
    }

    private function validate(array $data): array
    {
        $errors = [];
        $name   = trim($data['name']);

        if ($name === '' || mb_strlen($name) > 80) {
            $errors['name'] = 'Le nom est obligatoire (80 caractères maximum).';
        }

        if (mb_strlen(trim($data['phone'])) > 30) {
            $errors['phone'] = 'Le téléphone ne doit pas dépasser 30 caractères.';
        }

        if (mb_strlen(trim($data['address'])) > 255) {
            $errors['address'] = "L'adresse ne doit pas dépasser 255 caractères.";
        }

        return $errors;
    }

    public function destroy(string $id): void
    {
        if (!CustomerModel::delete((int) $id)) {
            Flight::notFound();
            return;
        }

        AuditModel::record('soft_delete', (int) $_SESSION['user_id'], 'customers', (int) $id);
        flash('success', 'Client désactivé.');
        Flight::redirect('/customers');
    }
}
