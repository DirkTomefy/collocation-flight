<?php

namespace App\api\v2;

use App\models\OrderModel;
use Flight;

class CommandeControllerV2
{
    private const LIMITE_DEFAUT = 10;
    private const LIMITE_MAX    = 100;

    public static function lister(): void
    {
        $query = Flight::request()->query;
        $champs = [];

        $page = 1;
        if (isset($query['page'])) {
            $page = OrderModel::id($query['page']);
            if ($page === null) {
                $champs['page'] = 'page doit être un entier supérieur ou égal à 1.';
            }
        }

        $limite = self::LIMITE_DEFAUT;
        if (isset($query['limite'])) {
            $limite = OrderModel::id($query['limite']);
            if ($limite === null || $limite > self::LIMITE_MAX) {
                $champs['limite'] = 'limite doit être un entier entre 1 et ' . self::LIMITE_MAX . '.';
                $limite = null;
            }
        }

        $filtres = [];
        if (isset($query['statut'])) {
            $statut = OrderModel::status($query['statut']);
            if ($statut === null) {
                $champs['statut'] = 'statut doit valoir : ' . implode(', ', OrderModel::STATUSES) . '.';
            } else {
                $filtres['status'] = $statut;
            }
        }

        if ($champs !== []) {
            self::erreur('VALIDATION', 'Paramètres invalides.', 422, $champs);
            return;
        }

        $resultat = OrderModel::search($filtres, 'date', 'desc', $limite, ($page - 1) * $limite);

        Flight::json([
            'data' => array_map([CommandePresenterV2::class, 'presenter'], $resultat['rows']),
            'meta' => ['page' => $page, 'limite' => $limite, 'total' => $resultat['total']],
        ]);
    }

    public static function lire($id): void
    {
        $id = OrderModel::id($id);
        $commande = $id === null ? null : OrderModel::findById($id);

        if ($commande === null) {
            self::erreur('NON_TROUVE', 'Commande introuvable.', 404);
            return;
        }

        Flight::json(['data' => CommandePresenterV2::presenter($commande)]);
    }

    private static function erreur(string $code, string $message, int $status, array $champs = []): void
    {
        $erreur = ['code' => $code, 'message' => $message];
        if ($champs !== []) {
            $erreur['champs'] = $champs;
        }

        Flight::json(['erreur' => $erreur], $status);
    }
}