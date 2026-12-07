<?php
use App\controllers\AuthController;
use App\middlewares\AuthMiddleware;
use App\middlewares\RoleMiddleware;

Flight::route('GET /',  [AuthController::class, 'home']);

Flight::route('GET /register',  [AuthController::class, 'showRegister']);
Flight::route('POST /register', [AuthController::class, 'register']);
Flight::route('GET /login', [AuthController::class, 'showLogin']);
Flight::route('POST /login', [AuthController::class, 'login']);

Flight::route('GET /hello',  [AuthController::class, 'hello']);

Flight::group('', function () {
    Flight::route('POST /logout', [AuthController::class, 'logout']);

    Flight::group('', function () {
    }, [new RoleMiddleware('gestionnaire')]);

    Flight::group('', function () {
    }, [new RoleMiddleware('admin')]);
}, [new AuthMiddleware()]);
