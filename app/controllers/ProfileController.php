<?php

namespace App\controllers;

use App\models\UserModel;
use Flight;

class ProfileController
{
    public function show(): void
    {
        $this->render('index', 'Profil', [
            'profile' => UserModel::findProfile((int) $_SESSION['user_id']),
        ]);
    }

    public function edit(): void
    {
        $this->render('edit', 'Modifier', [
            'old'    => UserModel::findProfile((int) $_SESSION['user_id']),
            'errors' => [],
        ]);
    }

    public function update(): void
    {
        $name  = trim(input('name'));
        $email = trim(input('email'));

        $errors = UserModel::updateProfile((int) $_SESSION['user_id'], $name, $email);

        if ($errors) {
            Flight::response()->status(422);
            $this->render('edit', 'Modifier', [
                'old'    => ['name' => $name, 'email' => $email],
                'errors' => $errors,
            ]);
            return;
        }

        $_SESSION['user_name'] = $name;
        flash('success', 'Profil mis à jour.');
        Flight::redirect('/profile');
    }

    public function editPassword(): void
    {
        $this->render('password', 'Mot de passe', ['errors' => []]);
    }

    public function updatePassword(): void
    {
        $errors = UserModel::changePassword(
            (int) $_SESSION['user_id'],
            input('current_password'),
            input('password'),
            input('password_confirm')
        );

        if ($errors) {
            Flight::response()->status(422);
            $this->render('password', 'Mot de passe', ['errors' => $errors]);
            return;
        }

        session_regenerate_id(true);
        flash('success', 'Mot de passe modifié.');
        Flight::redirect('/profile');
    }

    private function render(string $page, string $label, array $data): void
    {
        $breadcrumb = [['label' => 'Accueil', 'url' => '/']];
        if ($page !== 'index') {
            $breadcrumb[] = ['label' => 'Profil', 'url' => '/profile'];
        }
        $breadcrumb[] = ['label' => $label, 'url' => null];

        view('profile/' . $page, $data + ['breadcrumb' => $breadcrumb]);
    }
}