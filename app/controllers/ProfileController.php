<?php

namespace App\controllers;

use App\models\UserModel;
use Flight;

class ProfileController
{
    public function show(): void
    {
        $this->render(UserModel::findProfile((int) $_SESSION['user_id']), []);
    }

    public function update(): void
    {
        //! l'identifiant vient de la session, jamais du formulaire
        $id    = (int) $_SESSION['user_id'];
        $name  = trim(input('name'));
        $email = trim(input('email'));

        $errors = UserModel::updateProfile($id, $name, $email);

        if ($errors) {
            Flight::response()->status(422);
            $this->render(['name' => $name, 'email' => $email], $errors);
            return;
        }

        $_SESSION['user_name'] = $name;
        flash('success', 'Profil mis à jour.');
        Flight::redirect('/profile');
    }

    private function render(array $old, array $errors): void
    {
        view('profile/index', [
            'old'        => $old,
            'errors'     => $errors,
            'breadcrumb' => [
                ['label' => 'Accueil', 'url' => '/'],
                ['label' => 'Profil', 'url' => null],
            ],
        ]);
    }
}