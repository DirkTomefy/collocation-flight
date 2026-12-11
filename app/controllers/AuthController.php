<?php

namespace App\controllers;

use App\models\AuditModel;
use App\models\UserModel;
use Flight;

class AuthController
{

    public function showRegister(): void
    {
        $user = empty($_SESSION['user_id'])
            ? null
            : UserModel::findSessionUser((int) $_SESSION['user_id']);

        if ($user !== null) {
            Flight::redirect($user['verified'] ? '/' : '/verification-required');
            return;
        }

        view('auth/register', ['errors' => [], 'old' => []]);
    }
    public function hello():void{
        view('hello');
    }
    public function register(): void
    {
        if (already_sent()) {
            return;
        }

        $name     = trim(input('name'));
        $email    = trim(input('email'));
        $password = input('password');
        $confirm  = input('password_confirm');

        $result = UserModel::register($name, $email, $password, $confirm);

        if (!$result['errors']) {
            mark_sent('/login');
            VerificationController::sendLink($result['id'], UserModel::normalizeEmail($email));
            flash('success', 'Compte créé. Un lien de vérification a été envoyé à votre adresse.');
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
        $user = empty($_SESSION['user_id'])
            ? null
            : UserModel::findSessionUser((int) $_SESSION['user_id']);

        if ($user !== null) {
            Flight::redirect($user['verified'] ? '/' : '/verification-required');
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
            $this->logFailedLogin($email);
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
        flash('success', 'Connexion réussie.');
 
        Flight::redirect(UserModel::isVerified((int) $user['id']) ? '/' : '/verification-required');
    }

    private function logFailedLogin(string $email): void
    {
        $email = UserModel::normalizeEmail($email);
        $account = UserModel::findByEmail($email);
        $details = filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : 'adresse non valide';

        AuditModel::record('login_failed', null, 'users', $account === null ? null : (int) $account['id'], $details);
    }

    public function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('success', 'Vous êtes déconnecté.');

        Flight::redirect('/login');
    }
}