<?php

namespace App\controllers;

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
}
