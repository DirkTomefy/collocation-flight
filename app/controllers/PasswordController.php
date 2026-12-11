<?php

namespace App\controllers;

use App\models\TokenModel;
use App\models\UserModel;
use Flight;

class PasswordController
{
    private const MAX_REQUESTS = 3;
    private const INVALID_LINK = 'Ce lien est invalide ou expiré. Faites une nouvelle demande.';

    public function showForgot(): void
    {
        $this->renderForgot();
    }

    public function sendLink(): void
    {
        $email = UserModel::normalizeEmail(input('email'));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Flight::response()->status(422);
            $this->renderForgot(['email' => $email, 'error' => 'Adresse e-mail invalide.']);
            return;
        }

        if (TokenModel::countRequests($email) < self::MAX_REQUESTS) {
            TokenModel::recordRequest($email);
            $this->mailLink($email);
        }

        $this->renderForgot(['sent' => true]);
    }

    private function mailLink(string $email): void
    {
        $user = UserModel::findByEmail($email);
        if ($user === null) {
            return;
        }

        $link = Flight::get('app.url') . '/reset-password?token=' . TokenModel::create((int) $user['id']);
        send_mail($email, 'Nouveau mot de passe', "Lien valable 1 heure, une seule fois :\n$link");
    }

    public function showReset(): void
    {
        $token = query('token');

        if (TokenModel::findValid($token) === null) {
            $this->rejectLink();
            return;
        }

        $this->renderReset($token, []);
    }

    public function reset(): void
    {
        $token = input('token');

        if (TokenModel::findValid($token) === null) {
            $this->rejectLink();
            return;
        }

        $password = input('password');
        $errors = UserModel::passwordErrors($password, input('password_confirm'));
        if ($errors !== []) {
            Flight::response()->status(422);
            $this->renderReset($token, $errors);
            return;
        }

        $userId = TokenModel::consume($token);
        if ($userId === null) {
            $this->rejectLink();
            return;
        }

        UserModel::updatePassword($userId, $password);
        flash('success', 'Mot de passe modifié. Vous pouvez vous connecter.');
        Flight::redirect('/login');
    }

    private function rejectLink(): void
    {
        Flight::response()->status(422);
        $this->renderForgot(['error' => self::INVALID_LINK]);
    }

    private function renderForgot(array $data = []): void
    {
        view('auth/forgot', $data + ['email' => '', 'error' => null, 'sent' => false]);
    }

    private function renderReset(string $token, array $errors): void
    {
        Flight::response()->header('Referrer-Policy', 'no-referrer');
        view('auth/reset', ['token' => $token, 'errors' => $errors]);
    }
}
