<?php
// Environnement Twig : dossier des vues, fonctions et variables globales.
Flight::register('view', \Twig\Environment::class, [
    new \Twig\Loader\FilesystemLoader(__DIR__ . '/../views'),
    ['strict_variables' => true],
], function (\Twig\Environment $twig) {
    // is_safe html : le champ caché n'est pas échappé par Twig.
    $twig->addFunction(new \Twig\TwigFunction('csrf_field', 'csrf_field', ['is_safe' => ['html']]));

    // Nom de la personne connectée, null pour un visiteur.
    $twig->addGlobal('current_user', empty($_SESSION['user_id']) ? null : $_SESSION['user_name']);
});
