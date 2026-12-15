<?php
namespace App\Api;
use Flight;
class Reponse
{
    public static function ok($data, int $code = 200): void
    {
        Flight::json($data, $code);
    }

    public static function erreur(string $message, int $code): void
    {
        Flight::json(['erreur' => $message], $code);
    }
    public static function concat(array $erreurs): string
{
    $message = '';

    foreach ($erreurs as $champ => $erreur) {
        if ($message !== '') {
            $message .= ', ';
        }

        $message .= $champ . ' : ' . $erreur;
    }

    return $message;
}
}