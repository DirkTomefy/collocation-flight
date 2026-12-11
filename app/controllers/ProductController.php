<?php

namespace App\controllers;

use App\models\AuditModel;
use App\models\ProductModel;
use Flight;
use InvalidArgumentException;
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
    public function show(string $id): void
    {
        $product = ProductModel::findById((int) $id);

        if ($product === null) {
            Flight::notFound();
            return;
        }

        view('products/show', [
            'product'    => $product,
            'breadcrumb' => [
                ['label' => 'Accueil', 'url' => '/'],
                ['label' => 'Produits', 'url' => '/products'],
                ['label' => $product['name'], 'url' => null],
            ],
        ]);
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
        $errors = $this->validate($data, true);

        if ($errors === []) {
            try {
                $productId = ProductModel::insert(
                    trim($data['name']),
                    (int) $data['category_id'],
                    (int) $data['price'],
                    (int) $data['stock'],
                    $this->userId()
                );

                mark_sent('/products/' . $productId);
                flash('success', 'Produit enregistré.');
                Flight::redirect('/products');
                return;
            } catch (InvalidArgumentException $e) {
                $errors = $this->modelErrors($e);
            }
        }

        Flight::response()->status(422);
        $this->renderForm(null, $data, $errors);
    }

      public function update(string $id): void
    {
        $productId = (int) $id;
        $product   = ProductModel::findById($productId);

        if ($product === null) {
            Flight::notFound();
            return;
        }

        $data   = $this->submitted();
        $errors = $this->validate($data, false);

        if ($errors === []) {
            try {
                ProductModel::update(
                    $productId,
                    (int) $data['category_id'],
                    (int) $data['price'],
                    (int) $data['stock'],
                    $this->userId(),
                    $data['reason'] !== '' ? $data['reason'] : 'Modification manuelle'
                );

                flash('success', 'Produit modifié.');
                Flight::redirect('/products');
                return;
            } catch (InvalidArgumentException $e) {
                $errors = $this->modelErrors($e);
            }
        }

        Flight::response()->status(422);
        $this->renderForm($product, $data, $errors);
    }

     public function edit(string $id): void
    {
        $product = ProductModel::findById((int) $id);

        if ($product === null) {
            Flight::notFound();
            return;
        }

        $this->renderForm($product, $product, []);
    }

    public function confirmDelete(string $id): void
    {
        $product = ProductModel::findById((int) $id);

        if ($product === null) {
            Flight::notFound();
            return;
        }

        view('products/delete', [
            'product'    => $product,
            'ordered'    => ProductModel::isOrdered((int) $id),
            'breadcrumb' => [
                ['label' => 'Accueil', 'url' => '/'],
                ['label' => 'Produits', 'url' => '/products'],
                ['label' => $product['name'], 'url' => '/products/' . $product['id']],
                ['label' => 'Supprimer', 'url' => null],
            ],
        ]);
    }

    public function destroy(string $id): void
    {
        if (ProductModel::findById((int) $id) === null) {
            Flight::notFound();
            return;
        }

        if (!ProductModel::delete((int) $id)) {
            flash('error', 'Suppression refusée : ce produit a déjà été commandé.');
            Flight::redirect('/products/' . (int) $id);
            return;
        }

        AuditModel::record('soft_delete', (int) $_SESSION['user_id'], 'products', (int) $id);
        flash('success', 'Produit supprimé.');
        Flight::redirect('/products');
    }

    private function renderForm(?array $product, array $values, array $errors): void
    {
        $breadcrumb = [
            ['label' => 'Accueil', 'url' => '/'],
            ['label' => 'Produits', 'url' => '/products'],
        ];

        if ($product === null) {
            $breadcrumb[] = ['label' => 'Nouveau produit', 'url' => null];
        } else {
            $breadcrumb[] = ['label' => $product['name'], 'url' => null];
            $breadcrumb[] = ['label' => 'Modifier', 'url' => null];
        }

        view('products/form', [
            'product'    => $product,
            'values'     => $values + ['name' => '', 'category_id' => '', 'price' => '', 'stock' => '', 'reason' => ''],
            'errors'     => $errors,
            'categories' => ProductModel::categoryOptions(),
            'breadcrumb' => $breadcrumb,
        ]);
    }

    private function submitted(): array
    {
        return [
            'name'        => input('name'),
            'category_id' => input('category_id'),
            'price'       => input('price'),
            'stock'       => input('stock'),
            'reason'      => trim(input('reason')),
        ];
    }

    private function validate(array $data, bool $isNew): array
    {
        $errors = [];

        // Le nom n'est saisi qu'à la création : ProductModel::update() ne le modifie pas
        if ($isNew) {
            $name = trim($data['name']);

            if ($name === '' || mb_strlen($name) > 100) {
                $errors['name'] = 'Le nom est obligatoire (100 caractères maximum).';
            }
        }

        $categoryId = filter_var($data['category_id'], FILTER_VALIDATE_INT);
        if ($categoryId === false || !array_key_exists($categoryId, ProductModel::categoryOptions())) {
            $errors['category_id'] = 'Choisissez une catégorie.';
        }

        if (filter_var($data['price'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            $errors['price'] = 'Le prix doit être un nombre entier supérieur à 0.';
        }

        if (filter_var($data['stock'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) === false) {
            $errors['stock'] = 'Le stock doit être un nombre entier positif ou nul.';
        }

        if (mb_strlen($data['reason']) > 100) {
            $errors['reason'] = 'Le motif ne doit pas dépasser 100 caractères.';
        }

        return $errors;
    }

    private function modelErrors(InvalidArgumentException $e): array
    {
        $message = $e->getMessage();

        return $message === 'Ce nom de produit existe déjà.'
            ? ['name' => $message]
            : ['form' => $message];
    }

    private function userId(): ?int
    {
        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }
}