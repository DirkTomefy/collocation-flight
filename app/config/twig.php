<?php
Flight::register('view', \Twig\Environment::class, [
    new \Twig\Loader\FilesystemLoader(__DIR__ . '/../views'),
    ['strict_variables' => true],
], function (\Twig\Environment $twig) {
    $twig->addFunction(new \Twig\TwigFunction('csrf_field', 'csrf_field', ['is_safe' => ['html']]));

    $twig->addGlobal('current_user', empty($_SESSION['user_id']) ? null : $_SESSION['user_name']);
});
