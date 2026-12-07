<?php
// Environnement Twig : dossier des vues, fonctions et variables globales.
Flight::register('view', \Twig\Environment::class, [
    new \Twig\Loader\FilesystemLoader(__DIR__ . '/../views'),
    ['strict_variables' => true],
]);
