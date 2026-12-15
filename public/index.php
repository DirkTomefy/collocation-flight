<?php
require __DIR__ . '/../vendor/autoload.php';

use App\middlewares\CsrfMiddleware;

const SESSION_TIMEOUT = 30 * 60;
ini_set('session.gc_maxlifetime', (string) SESSION_TIMEOUT);

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

if (!empty($_SESSION['user_id'])) {
    if (time() - ($_SESSION['last_activity'] ?? 0) > SESSION_TIMEOUT) {
        $_SESSION = ['session_expired' => true];
        session_regenerate_id(true);
    } else {
        $_SESSION['last_activity'] = time();
    }
}

$config = require __DIR__ . '/../app/config/config.php';

Flight::register('db', \flight\database\SimplePdo::class, [ $config['db']['dsn'] ], function ($db) {
    $db->exec('PRAGMA foreign_keys = ON');
});

require __DIR__ . '/../app/config/twig.php';
Flight::set('app.url', $config['app']['url']);
Flight::set('flight.log_errors', true);

Flight::map('notFound', function () {
    Flight::halt(404, twig()->render('errors/404.twig'));
});
Flight::map('error', function (Throwable $e) {
    error_log((string) $e);
    try {
        $page = twig()->render('errors/500.twig', ['current_user' => null, 'current_path' => '']);
    } catch (Throwable) {
        $page = 'Erreur du serveur.';
    }
    if (ob_get_length()) {
        ob_clean();
    }
    Flight::response()->clearBody();
    Flight::halt(500, $page);
});

// Flight::before('start', [CsrfMiddleware::class, 'handle']);

require __DIR__ . '/../app/config/routes.php';
require __DIR__ . '/../app/api/routes.php';

Flight::start();
