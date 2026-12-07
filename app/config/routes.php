<?php
use App\controllers\AuthController;

Flight::route('GET /',  [AuthController::class, 'home']);

Flight::route('GET /register',  [AuthController::class, 'showRegister']);
Flight::route('POST /register', [AuthController::class, 'register']);
Flight::route('GET /login', [AuthController::class, 'showLogin']);
Flight::route('POST /login', [AuthController::class, 'login']);
Flight::route('POST /logout', [AuthController::class, 'logout']);

Flight::route('GET /hello',  [AuthController::class, 'hello']);
