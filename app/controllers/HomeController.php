<?php

namespace App\controllers;

class HomeController
{
    public function index(): void
    {
        view('home/index', [
            'breadcrumb' => [
                ['label' => 'Accueil', 'url' => null],
            ],
        ]);
    }
}
