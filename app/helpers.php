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

function form_token_field(): string
{
    return '<input type="hidden" name="_form" value="' . bin2hex(random_bytes(16)) . '">';
}

function already_sent(): bool
{
    $url = $_SESSION['sent_forms'][input('_form')] ?? null;

    if ($url === null) {
        return false;
    }

    flash('warning', 'Ce formulaire a déjà été envoyé : rien n\'a été créé en double.');
    Flight::redirect($url);

    return true;
}

function mark_sent(string $url): void
{
    if (input('_form') !== '') {
        $_SESSION['sent_forms'][input('_form')] = $url;
        $_SESSION['sent_forms'] = array_slice($_SESSION['sent_forms'], -20, null, true);
    }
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