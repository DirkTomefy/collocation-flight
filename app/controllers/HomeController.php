<?php

namespace App\controllers;

use App\models\UserModel;
use Flight;

class HomeController
{
    public function index(): void
    {
        if (!empty($_SESSION['user_id']) && !UserModel::isVerified((int) $_SESSION['user_id'])) {
            Flight::redirect('/verification-required');
            return;
        }

        view('home/index', [
            'breadcrumb' => [
                ['label' => 'Accueil', 'url' => null],
            ],
        ]);
    }
}
