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

function send_mail(string $to, string $subject, string $body): void
{
    $to = str_replace(["\r", "\n"], '', $to);
    $mail = '[' . gmdate('Y-m-d H:i:s') . " UTC]\nÀ : $to\nObjet : $subject\n$body\n\n";

    if (file_put_contents(__DIR__ . '/../storage/mails.log', $mail, FILE_APPEND | LOCK_EX) === false) {
        throw new RuntimeException('Écriture impossible dans storage/mails.log.');
    }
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