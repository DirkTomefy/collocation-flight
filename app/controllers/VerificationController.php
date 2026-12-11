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

    public function resend(): void
    {
        $email = UserModel::normalizeEmail(input('email'));

        if (mb_strlen($email) <= 150 && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            if (TokenModel::countVerificationRequests($email) < self::MAX_REQUESTS) {
                TokenModel::recordVerificationRequest($email);

                $user = UserModel::findByEmail($email);
                if ($user !== null && !UserModel::isVerified((int) $user['id'])) {
                    self::sendLink((int) $user['id'], $email);
                }
            }
        }

        flash('success', 'Si un compte non vérifié correspond à cette adresse, un lien de vérification vient de lui être envoyé.');
        Flight::redirect('/login');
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
