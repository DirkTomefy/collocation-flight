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
        //        ou 404 si elle n'existe pas (voir partie 3)
    }

    public static function ajouter(): void
{
    $data       = Flight::request()->data;
    $customerId = OrderModel::id($data['customer_id'] ?? null);
    $userId     = OrderModel::id($data['user_id'] ?? null);   
    $lines      = $data['lines'] ?? [];

    $orderId = OrderModel::insert($customerId, $userId, $lines);

}
}