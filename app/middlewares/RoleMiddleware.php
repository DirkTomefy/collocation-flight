<?php

namespace App\middlewares;

use Flight;
use InvalidArgumentException;

class RoleMiddleware
{
    private const LEVELS = ['user' => 1, 'gestionnaire' => 2, 'admin' => 3];

    public function __construct(private string $minimum)
    {
        if (!isset(self::LEVELS[$minimum])) {
            throw new InvalidArgumentException("Rôle inconnu : $minimum");
        }
    }

    public function before(): void
    {
        $role = AuthMiddleware::currentRole();

        if ((self::LEVELS[$role] ?? 0) < self::LEVELS[$this->minimum]) {
            Flight::halt(403, Flight::view()->render('errors/403.twig', [
                'message' => "Vous n'avez pas le droit d'ouvrir cette page.",
            ]));
        }
    }
}
