<?php
namespace App\api\v1;

use App\models\OrderModel as ModelsOrderModel;
use Flight;


class CommandeControllerV1
{
    public static function lister(): void
    {
        $liste = ModelsOrderModel::lister();
         Flight::json($liste);
    }

    public static function lire($id): void
    {

        $id =(int)$id;
        // TODO : trouver la commande, répondre 200 avec l'objet
        
        $order= ModelsOrderModel::findById($id);
        if (!$order) {
             Flight::json([]);
        }
        else{
             Flight::json($order,200);
        }
        //        ou 404 si elle n'existe pas (voir partie 3)
    }
}