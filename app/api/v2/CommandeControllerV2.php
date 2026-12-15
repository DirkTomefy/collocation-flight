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
            self::erreur('VALIDATION', 'Paramètres invalides.', 400, $champs);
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

    public static function ajouter(): void
    {
        $data = self::corps();
        if ($data === null) {
            return;
        }

        [$colonnes, $champs] = self::valider($data, true);
        if ($champs !== []) {
            self::erreur('VALIDATION', 'Données invalides.', 400, $champs);
            return;
        }

        $id = OrderModel::creer($colonnes);

        Flight::response()->header('Location', "/api/v2/commandes/$id");
        Flight::json(['data' => CommandePresenterV2::presenter(OrderModel::findById($id))], 201);
    }

    public static function modifier($id): void
    {
        $id = OrderModel::id($id);
        if ($id === null || OrderModel::findById($id) === null) {
            self::erreur('NON_TROUVE', 'Commande introuvable.', 404);
            return;
        }

        $data = self::corps();
        if ($data === null) {
            return;
        }

        [$colonnes, $champs] = self::valider($data, false);
        if ($champs !== []) {
            self::erreur('VALIDATION', 'Données invalides.', 400, $champs);
            return;
        }
        if ($colonnes === []) {
            self::erreur('VALIDATION', 'Aucun champ à modifier.', 400);
            return;
        }

        OrderModel::modifier($id, $colonnes);

        Flight::json(['data' => CommandePresenterV2::presenter(OrderModel::findById($id))]);
    }

    public static function supprimer($id): void
    {
        $id = OrderModel::id($id);
        if ($id === null || OrderModel::findById($id) === null) {
            self::erreur('NON_TROUVE', 'Commande introuvable.', 404);
            return;
        }

        OrderModel::supprimer($id);

        Flight::halt(204, '');
    }

    private static function corps(): ?array
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            self::erreur('JSON_INVALIDE', 'Corps JSON invalide.', 400);
            return null;
        }

        return $data;
    }
    private static function valider(array $data, bool $creation): array
    {
        $colonnes = [];
        $champs   = [];

        if (array_key_exists('customer_id', $data)) {
            $id = self::entier($data['customer_id'], 1);
            $id === null
                ? $champs['customer_id'] = 'entier supérieur ou égal à 1 attendu'
                : $colonnes['customer_id'] = $id;
        } elseif ($creation) {
            $champs['customer_id'] = 'obligatoire';
        }

        if (array_key_exists('user_id', $data)) {
            if ($data['user_id'] === null) {
                $colonnes['user_id'] = null;
            } else {
                $id = self::entier($data['user_id'], 1);
                $id === null
                    ? $champs['user_id'] = 'entier supérieur ou égal à 1, ou null, attendu'
                    : $colonnes['user_id'] = $id;
            }
        }

        if (array_key_exists('montant', $data)) {
            $montant = $data['montant'];
            $valeur  = is_array($montant) ? self::entier($montant['valeur'] ?? null, 0) : null;

            if ($valeur === null) {
                $champs['montant'] = 'objet { "valeur": entier >= 0, "devise": "' . CommandePresenterV2::DEVISE . '" } attendu';
            } elseif (($montant['devise'] ?? CommandePresenterV2::DEVISE) !== CommandePresenterV2::DEVISE) {
                $champs['montant'] = 'devise acceptée : ' . CommandePresenterV2::DEVISE;
            } else {
                $colonnes['amount'] = $valeur;
            }
        } elseif ($creation) {
            $colonnes['amount'] = 0;
        }

        if (array_key_exists('statut', $data)) {
            $statut = is_string($data['statut']) ? OrderModel::status($data['statut']) : null;
            $statut === null
                ? $champs['statut'] = 'valeur attendue : ' . implode(', ', OrderModel::STATUSES)
                : $colonnes['status'] = $statut;
        } elseif ($creation) {
            $colonnes['status'] = 'draft';
        }

        if (array_key_exists('date_commande', $data)) {
            $date = OrderModel::date($data['date_commande']);
            $date === null
                ? $champs['date_commande'] = 'date valide au format AAAA-MM-JJ attendue'
                : $colonnes['created_at'] = $date;
        } elseif ($creation) {
            $colonnes['created_at'] = date('Y-m-d');
        }

        return [$colonnes, $champs];
    }

    private static function entier(mixed $valeur, int $min): ?int
    {
        if (!is_int($valeur) && !is_string($valeur)) {
            return null;
        }

        $n = filter_var($valeur, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min]]);

        return $n === false ? null : $n;
    }

    /** Format d'erreur v2 : { "erreur": { "code", "message", "champs"? } } */
    private static function erreur(string $code, string $message, int $status, array $champs = []): void
    {
        $erreur = ['code' => $code, 'message' => $message];
        if ($champs !== []) {
            $erreur['champs'] = $champs;
        }

        Flight::json(['erreur' => $erreur], $status);
    }
}