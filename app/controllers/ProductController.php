<?php

namespace App\controllers;

use App\models\ProductModel;

class ProductController
{
    private const PER_PAGE    = 10;
    private const MAX_PAGE    = 1000000;
    private const MAX_KEYWORD = 100;

    public function index(): void
    {
        $keyword    = mb_substr(trim(query('q')), 0, self::MAX_KEYWORD);
        $categoryId = (int) query('category');   // 0 si absent ou invalide : le modèle ignore le filtre
        $sort       = array_key_exists(query('sort'), ProductModel::SORTS) ? query('sort') : 'name';
        $direction  = strtolower(query('direction')) === 'desc' ? 'desc' : 'asc';
        $page       = min(max(1, (int) query('page')), self::MAX_PAGE);

        $filters = ['keyword' => $keyword, 'category_id' => $categoryId];
        $result  = ProductModel::search($filters, $sort, $direction, self::PER_PAGE, ($page - 1) * self::PER_PAGE);
        $pages   = max(1, (int) ceil($result['total'] / self::PER_PAGE));

        if ($page > $pages) {
            $page   = $pages;
            $result = ProductModel::search($filters, $sort, $direction, self::PER_PAGE, ($page - 1) * self::PER_PAGE);
        }

        // Paramètres conservés dans les liens de pagination et de tri
        $params = ['sort' => $sort, 'direction' => $direction];
        if ($keyword !== '') {
            $params['q'] = $keyword;
        }
        if ($categoryId > 0) {
            $params['category'] = $categoryId;
        }

        view('products/index', [
            'products'   => $result['rows'],
            'total'      => $result['total'],
            'page'       => $page,
            'pages'      => $pages,
            'keyword'    => $keyword,
            'categoryId' => $categoryId > 0 ? $categoryId : '',
            'categories' => ProductModel::categoryOptions(),
            'sort'       => $sort,
            'direction'  => $direction,
            'params'     => $params,
            'breadcrumb' => [
                ['label' => 'Accueil', 'url' => '/'],
                ['label' => 'Produits', 'url' => null],
            ],
        ]);
    }
}