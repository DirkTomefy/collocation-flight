<?php

namespace App\api\v1;

use flight\util\Collection;

class CommandePresenterV1
{
    /** Champ de la base => noms acceptés en entrée v1 (le premier présent est utilisé). */
    private const ENTREE = [
        'customer_id' => ['customer_id', 'client'],
        'user_id'     => ['user_id'],
        'amount'      => ['montant', 'amount'],
        'status'      => ['statut', 'status'],
        'created_at'  => ['date_cmd', 'created_at'],
    ];

    /** Champ de la base => nom affiché dans les messages d'erreur v1. */
    private const NOMS = [
        'customer_id' => 'client',
        'user_id'     => 'user_id',
        'amount'      => 'montant',
        'status'      => 'statut',
        'created_at'  => 'date_cmd',
    ];

    /** Sortie : la v1 renvoie les champs tels que la base les fournit. */
    public static function presenter(array|Collection $c): array
    {
        return $c instanceof Collection ? $c->getData() : $c;
    }

    /** Entrée : traduit les noms de champs v1 vers ceux de la base. */
    public static function versBase(array $data): array
    {
        $base = [];
        foreach (self::ENTREE as $champ => $alias) {
            foreach ($alias as $nom) {
                if (array_key_exists($nom, $data)) {
                    $base[$champ] = $data[$nom];
                    break;
                }
            }
        }

        return $base;
    }

    /** Erreurs : format v1, un simple message, ex. "montant : entier positif ou nul attendu". */
    public static function message(array $erreurs): string
    {
        $messages = [];
        foreach ($erreurs as $champ => $texte) {
            $messages[] = (self::NOMS[$champ] ?? $champ) . ' : ' . $texte;
        }

        return implode(' ; ', $messages);
    }
}