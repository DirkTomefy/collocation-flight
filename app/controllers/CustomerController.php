<?php

namespace App\controllers;

use App\models\CustomerModel;

class CustomerController
{
    private const PER_PAGE = 10;
    private const MAX_PAGE = 1000000;

    public function index(): void
    {
        $page   = min(max(1, (int) query('page')), self::MAX_PAGE);
        $result = CustomerModel::findAll($page, self::PER_PAGE);
        $pages  = max(1, (int) ceil($result['total'] / self::PER_PAGE));

        if ($page > $pages) {
            $page   = $pages;
            $result = CustomerModel::findAll($page, self::PER_PAGE);
        }

        view('customers/index', [
            'customers'  => $result['rows'],
            'total'      => $result['total'],
            'page'       => $page,
            'pages'      => $pages,
            'params'     => [],
            'breadcrumb' => [
                ['label' => 'Accueil', 'url' => '/'],
                ['label' => 'Colocataire', 'url' => null],
            ],
        ]);
    }
}