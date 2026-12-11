<?php

namespace App\controllers;

use App\models\TokenModel;
use App\models\UserModel;
use Flight;

class VerificationController
{
    private const LIFETIME = 86400;
    private const MAX_REQUESTS = 3;

    public static function sendLink(int $userId, string $email): void
    {
        $token = TokenModel::create($userId, self::LIFETIME, 'verify');
        $link = Flight::get('app.url') . '/verify-email?token=' . $token;

        send_mail($email, 'Vérifiez votre adresse', "Lien valable 24 heures, une seule fois :\n$link");
    }

    public function showPending(): void
    {
        if (empty($_SESSION['user_id'])) {
            Flight::redirect('/login');
            return;
        }

        $user = UserModel::findSessionUser((int) $_SESSION['user_id']);
        if ($user === null) {
            $_SESSION = [];
            Flight::redirect('/login');
            return;
        }

        if ($user['verified']) {
            Flight::redirect('/');
            return;
        }

        view('auth/verification-required');
    }

    public function resend(): void
    {
        if (empty($_SESSION['user_id'])) {
            Flight::redirect('/login');
            return;
        }

        $userId = (int) $_SESSION['user_id'];
        if (UserModel::isVerified($userId)) {
            Flight::redirect('/');
            return;
        }

        $email = UserModel::findEmailById($userId);
        if ($email === null) {
            $_SESSION = [];
            Flight::redirect('/login');
            return;
        }

        if (TokenModel::countVerificationRequests($email) < self::MAX_REQUESTS) {
            TokenModel::recordVerificationRequest($email);
            self::sendLink($userId, $email);
            flash('success', 'Un nouveau lien de vérification a été envoyé.');
        } else {
            flash('warning', 'La limite de renvois est atteinte. Réessayez dans une heure.');
        }

        Flight::redirect('/verification-required');
    }

    public function verify(): void
    {
        $userId = TokenModel::consume(query('token'), 'verify');

        if ($userId === null) {
            flash('error', 'Ce lien de vérification est invalide ou expiré.');
        } else {
            UserModel::markVerified($userId);
            flash('success', 'Adresse e-mail vérifiée.');
        }

        Flight::redirect(empty($_SESSION['user_id']) ? '/login' : '/');
    }
}
