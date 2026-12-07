<?php

namespace App\controllers;

use App\models\UserModel;
use Flight;

class AuthController
{

    public function home(): void
    {
        view('home/index');
    }

    public function showRegister(): void
    {
        if (!empty($_SESSION['user_id'])) {
            Flight::redirect('/');
            return;
        }

        view('auth/register', ['errors' => [], 'old' => []]);
    }
    public function hello():void{
        view('hello');
    }
    public function register(): void
    {
        $name     = trim(input('name'));
        $email    = trim(input('email'));
        $password = input('password');
        $confirm  = input('password_confirm');

        $result = UserModel::register($name, $email, $password, $confirm);

        if (!$result['errors']) {
            Flight::redirect('/login');
            return;
        }

        Flight::response()->status(422);
        view('auth/register', [
            'errors' => $result['errors'],
            'old'    => ['name' => $name, 'email' => $email],
        ]);
    }

    public function showLogin(): void
    {
        if (!empty($_SESSION['user_id'])) {
            Flight::redirect('/');
            return;
        }

        $expired = !empty($_SESSION['session_expired']);
        unset($_SESSION['session_expired']);

        view('auth/login', ['error' => null, 'old' => [], 'expired' => $expired]);
    }

   public function login(): void
    {
        $email    = trim(input('email'));
        $password = input('password');

        $user = UserModel::authenticate($email, $password);
 
        if ($user === null) {
            Flight::response()->status(401);
            view('auth/login', [
                'error'   => 'E-mail ou mot de passe incorrect. Après 5 échecs, le compte est bloqué 15 minutes.',
                'old'     => ['email' => $email],
                'expired' => false,
            ]);
            return;
        }
 
        session_regenerate_id(true); 
        $_SESSION['user_id']       = (int) $user['id'];
        $_SESSION['user_name']     = (string) $user['name'];
        $_SESSION['last_activity'] = time();
 
        Flight::redirect('/');
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();

        Flight::redirect('/login');
    }
}