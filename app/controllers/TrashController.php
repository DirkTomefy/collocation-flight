<?php

namespace App\controllers;

use App\models\TrashModel;
use Flight;

class TrashController
{
    public function destroy(string $type, string $id): void
    {
        if (!TrashModel::contains($type, (int) $id)) {
            Flight::notFound();
            return;
        }

        if (TrashModel::purge($type, (int) $id)) {
            flash('success', 'Élément effacé définitivement.');
        } else {
            flash('error', 'Effacement refusé : des commandes sont liées à cet élément.');
        }

        Flight::redirect('/');
    }
}
