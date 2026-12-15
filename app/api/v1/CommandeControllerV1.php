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
        Flight::json($liste);
    }

    public static function lire($id): void
    {

        $id = (int)$id;
        // TODO : trouver la commande, répondre 200 avec l'objet

        $order = OrderModel::findById($id);
        if (!$order) {
            Reponse::erreur("Commandes introuvable", 404);
        } else {
            Reponse::ok($order);
        }
    }

    public static function ajouter(): void
    {
        $data = json_decode(Flight::request()->getBody(), true);

        // client = customer_id, montant = amount, statut = status, date_cmd = created_at
        // TODO : validation (partie 5)
        $erreur = OrderModel::valider($data);
        $erreurs = OrderModel::valider($data);

        if (!empty($erreurs)) {
            Reponse::erreur(Reponse::concat($erreurs), 400);
            return;
        } else {
            $id = OrderModel::creer([
                'customer_id' => $data['customer_id'] ?? $data['client'] ?? null,
                'amount'      => $data['montant'] ?? 0,
                'status'      => $data['statut'] ?? 'draft',
                'created_at'  => $data['date_cmd'] ?? date('Y-m-d'),
            ]);

            Flight::response()->header('Location', "/api/v1/commandes/$id");
            Reponse::ok(OrderModel::findById($id), 201);
        }
    }
    public static function modifier($id): void
    {
        $id = (int)$id;
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }
        $erreurs = OrderModel::valider($data);

        if (!empty($erreurs)) {
            Reponse::erreur(Reponse::concat($erreurs), 400);
            return;
        } else {
            $colonnes = [
                'customer_id' => $data['customer_id'] ?? $data['client'] ?? null,
                'amount'      => $data['montant'] ?? null,
                'status'      => $data['statut'] ?? null,
                'created_at'  => $data['date_cmd'] ?? null,
            ];
            $colonnes = array_filter($colonnes, fn($v) => $v !== null);

            $modifier = OrderModel::modifier($id, $colonnes);
            if ($modifier) {
                Reponse::ok(['message' => 'modification avec succes']);
            } else {
                Reponse::erreur('Modification non effectué', 404);
            }
        }
    }
    public static function supprimer($id): void
    {
        $id = (int)$id;
        $reussie = OrderModel::supprimer($id);
        if ($reussie) {
            Reponse::ok(['message' => 'Suppression avec succes']);
        } else {
            Reponse::erreur('Ressource non trouvée', 404);
        }
    }
}
