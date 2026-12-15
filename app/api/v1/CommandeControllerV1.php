<?php

namespace App\api\v1;

use App\models\OrderModel as ModelsOrderModel;
use Flight;
use App\api\Reponse;


class CommandeControllerV1
{
    public static function lister(): void
    {
        $liste = ModelsOrderModel::lister();
        Flight::json($liste);
    }

    public static function lire($id): void
    {

        $id = (int)$id;
        // TODO : trouver la commande, répondre 200 avec l'objet

        $order = ModelsOrderModel::findById($id);
        if (!$order) {
            Reponse::erreur("Commandes introuvable", 404);
        } else {
            Reponse::ok($order);
        }
        //        ou 404 si elle n'existe pas (voir partie 3)
    }
    public static function modifier(int $id): void
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }
        $modifier = ModelsOrderModel::modifier($id, $data);
        if ($modifier) {
            Reponse::ok(['message' => 'modification avec succes']);
        } else {
            Reponse::erreur('Modification non effectué', 404);
        }
    }
    public static function supprimer(int $id): void 
    {
        $reussie= ModelsOrderModel::supprimer($id);
        if ($reussie) {
            Reponse::ok(['message' => 'Suppression avec succes']);
        }else{
            Reponse::erreur('Ressource non trouvée',404);
        }
    }
}
