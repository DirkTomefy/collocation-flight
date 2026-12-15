<?php
namespace App\api\v1;

use App\models\OrderModel ;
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

        $id =(int)$id;
        // TODO : trouver la commande, répondre 200 avec l'objet
        
        $order= OrderModel::findById($id);
        if (!$order) {
            Reponse::erreur("Commandes introuvable",404);
        }
        else{
            Reponse::ok($order);
        }
    }

    public static function ajouter(): void
    {
        $data = json_decode(Flight::request()->getBody(), true);

        // client = customer_id, montant = amount, statut = status, date_cmd = created_at
        // TODO : validation (partie 5)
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
