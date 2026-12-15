<?php

namespace App\api\v2;

use flight\util\Collection;

class CommandePresenterV2
{
    public const DEVISE = 'MGA';

    private const NOMS = [
        'amount'     => 'montant',
        'status'     => 'statut',
        'created_at' => 'date_commande',
    ];

    public static function presenter(array|Collection $c): array
    {
        if ($c instanceof Collection) {
            $c = $c->getData();
        }

        return [
            'id'            => (int) $c['id'],
            'client'        => $c['customer_name'],
            'montant'       => ['valeur' => (int) $c['amount'], 'devise' => self::DEVISE],
            'statut'        => $c['status'],
            'date_commande' => $c['created_at'],
        ];
    }

  
    public static function versBase(array $data): array
    {
        $base   = [];
        $champs = [];

        foreach (['customer_id', 'user_id'] as $nom) {
            if (array_key_exists($nom, $data)) {
                $base[$nom] = $data[$nom];
            }
        }

        if (array_key_exists('montant', $data)) {
            $montant = $data['montant'];
            if (!is_array($montant) || !array_key_exists('valeur', $montant)) {
                $champs['montant'] = 'objet { "valeur": entier >= 0, "devise": "' . self::DEVISE . '" } attendu';
            } elseif (($montant['devise'] ?? self::DEVISE) !== self::DEVISE) {
                $champs['montant'] = 'devise acceptée : ' . self::DEVISE;
            } else {
                $base['amount'] = $montant['valeur'];
            }
        }

        if (array_key_exists('statut', $data)) {
            $base['status'] = $data['statut'];
        }
        if (array_key_exists('date_commande', $data)) {
            $base['created_at'] = $data['date_commande'];
        }

        return [$base, $champs];
    }

    /** Erreurs : renomme les champs de la base avec les noms v2. */
    public static function champs(array $erreurs): array
    {
        $champs = [];
        foreach ($erreurs as $champ => $texte) {
            $champs[self::NOMS[$champ] ?? $champ] = $texte;
        }

        return $champs;
    }
}