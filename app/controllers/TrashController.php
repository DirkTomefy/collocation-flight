<?php

namespace App\controllers;

use App\models\AuditModel;
use App\models\TrashModel;
use Flight;

class TrashController
{
    private const TITLES = ['orders' => 'Commandes', 'customers' => 'Colocataires', 'products' => 'Produits'];

    public function index(): void
    {
        view('admin/trash', [
            'titles'     => self::TITLES,
            'items'      => TrashModel::all(),
            'breadcrumb' => [
                ['label' => 'Accueil', 'url' => '/'],
                ['label' => 'Corbeille', 'url' => null],
            ],
        ]);
    }

    public function confirm(string $type, string $id): void
    {
        $item = TrashModel::find($type, (int) $id);

        if ($item === null) {
            Flight::notFound();
            return;
        }

        view('admin/purge', [
            'type'       => $type,
            'item'       => $item,
            'breadcrumb' => [
                ['label' => 'Accueil', 'url' => '/'],
                ['label' => 'Corbeille', 'url' => '/admin/trash'],
                ['label' => 'Effacer définitivement', 'url' => null],
            ],
        ]);
    }

    public function destroy(string $type, string $id): void
    {
        $item = TrashModel::find($type, (int) $id);

        if ($item === null) {
            Flight::notFound();
            return;
        }

        if (TrashModel::purge($type, (int) $id)) {
            AuditModel::record('hard_delete', (int) $_SESSION['user_id'], $type, (int) $id, $item['label']);
            flash('success', 'Élément effacé définitivement.');
        } else {
            flash('error', 'Effacement refusé : des commandes ou un historique de stock sont liés à cet élément.');
        }

        Flight::redirect('/admin/trash');
    }
}
