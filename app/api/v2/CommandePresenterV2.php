<?php

namespace App\api\v2;

class CommandePresenterV2
{
    public const DEVISE = 'MGA';

    public static function presenter(array $c): array
    {
        return [
            'id'            => (int) $c['id'],
            'client'        => $c['customer_name'],
            'montant'       => ['valeur' => (int) $c['amount'], 'devise' => self::DEVISE],
            'statut'        => $c['status'],
            'date_commande' => $c['created_at'],
        ];
    }
}