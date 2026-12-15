<?php

namespace App\api\v1;

use App\models\OrderModel;
use Flight;
use App\api\Reponse;

class CommandeControllerV1
{
    public static function lister(): void
    {
        $liste = OrderModel::lister();
        Flight::json(array_map([CommandePresenterV1::class, 'presenter'], $liste));
    }

    public static function lire($id): void
    {
        $id = (int) $id;

        $order = OrderModel::findById($id);
        if (!$order) {
            Reponse::erreur('Commande introuvable', 404);
        } else {
            Reponse::ok(CommandePresenterV1::presenter($order));
        }
    }

    public static function ajouter(): void
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        [$colonnes, $erreurs] = OrderModel::valider(CommandePresenterV1::versBase($data), true);
        if ($erreurs !== []) {
            Reponse::erreur(CommandePresenterV1::message($erreurs), 400);
            return;
        }

        $id = OrderModel::creer($colonnes);

        Flight::response()->header('Location', "/api/v1/commandes/$id");
        Reponse::ok(CommandePresenterV1::presenter(OrderModel::findById($id)), 201);
    }

    public static function modifier($id): void
    {
        $id = (int) $id;
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        [$colonnes, $erreurs] = OrderModel::valider(CommandePresenterV1::versBase($data), false);
        if ($erreurs !== []) {
            Reponse::erreur(CommandePresenterV1::message($erreurs), 400);
            return;
        }
        if ($colonnes === []) {
            Reponse::erreur('Aucun champ à modifier', 400);
            return;
        }

        if (OrderModel::modifier($id, $colonnes)) {
            Reponse::ok(['message' => 'Modification avec succès']);
        } else {
            Reponse::erreur('Modification non effectuée', 404);
        }
    }

    public static function supprimer($id): void
    {
        $id = (int) $id;
        if (OrderModel::supprimer($id)) {
            Reponse::ok(['message' => 'Suppression avec succès']);
        } else {
            Reponse::erreur('Ressource non trouvée', 404);
        }
    }
}