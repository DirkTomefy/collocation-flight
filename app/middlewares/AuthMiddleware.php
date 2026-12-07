<?php

namespace App\middlewares;

use App\models\UserModel;
use Flight;

class AuthMiddleware
{
    public function before(): void
    {
        self::currentRole();
    }

    public static function currentRole(): string
    {
        if (!empty($_SESSION['user_id'])) {
            $role = UserModel::findRole((int) $_SESSION['user_id']);
            if ($role !== null) {
                return $role;
            }
            $_SESSION = [];
        }

        Flight::redirect('/login');
        exit;
    }
}
