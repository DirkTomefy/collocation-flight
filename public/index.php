<?php
// Point d'entrée : tout passe par ce fichier.
require __DIR__ . '/../vendor/autoload.php';

use App\middlewares\CsrfMiddleware;

// Expiration après 30 minutes d'inactivité.
const SESSION_TIMEOUT = 30 * 60;
ini_set('session.gc_maxlifetime', (string) SESSION_TIMEOUT); // sinon PHP peut effacer la session avant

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
Flight::set('flight.log_errors', true);

Flight::before('start', [CsrfMiddleware::class, 'handle']);

require __DIR__ . '/../app/config/routes.php';

Flight::start();   // toujours en dernier
