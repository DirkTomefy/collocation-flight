<?php
Flight::register('view', \Twig\Environment::class, [
    new \Twig\Loader\FilesystemLoader(__DIR__ . '/../views'),
    ['strict_variables' => true],
], function (\Twig\Environment $twig) {
    $twig->addFunction(new \Twig\TwigFunction('csrf_field', 'csrf_field', ['is_safe' => ['html']]));
    $twig->addFunction(new \Twig\TwigFunction('form_token_field', 'form_token_field', ['is_safe' => ['html']]));
     $twig->addFunction(new \Twig\TwigFunction('flash_messages', 'flash_messages'));
    $twig->addGlobal('current_user', empty($_SESSION['user_id'])
        ? null
        : \App\models\UserModel::findSessionUser((int) $_SESSION['user_id']));
    $twig->addGlobal('current_path', parse_url(Flight::request()->url, PHP_URL_PATH) ?: '/');
});
