<?php
function twig(): \Twig\Environment
{
    $view = Flight::view();
    if (!$view instanceof \Twig\Environment) {
        throw new LogicException('Flight::view() doit être un Twig\Environment.');
    }

    return $view;
}

function view(string $name, array $data = []): void
{
    echo twig()->render($name . '.twig', $data);
}

function input(string $key): string
{
    $value = Flight::request()->data[$key] ?? '';
    return is_string($value) ? $value : '';
}

function query(string $key): string
{
    $value = Flight::request()->query[$key] ?? '';
    return is_string($value) ? $value : '';
}

function csrf_token(): string
{
    return \App\middlewares\CsrfMiddleware::token();
}

function csrf_field(): string
{
    return '<input type="hidden" name="' . \App\middlewares\CsrfMiddleware::fieldName() . '" value="'
        . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}
function flash_messages(): array
{
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
 
    return $messages;
}
/*
!Remarque pour tsimbina voici comment on l'utilise :
<form method="post" action="/expenses">
  {{ csrf_field() }}
  ...
</form>
*/