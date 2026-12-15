<?php

use App\controllers\AuthController;
use App\controllers\CustomerController;
use App\controllers\DashboardController;
use App\controllers\HomeController;
use App\controllers\OrderController;
use App\controllers\PasswordController;
use App\controllers\ProductController;
use App\controllers\TrashController;
use App\middlewares\AuthMiddleware;
use App\middlewares\RoleMiddleware;
use App\controllers\UserController;
use App\controllers\VerificationController;
use App\models\CustomerModel;
use App\controllers\ProfileController;
Flight::route('GET /',  [HomeController::class, 'index']);

Flight::route('GET /register',  [AuthController::class, 'showRegister']);
Flight::route('POST /register', [AuthController::class, 'register']);
Flight::route('GET /login', [AuthController::class, 'showLogin']);
Flight::route('POST /login', [AuthController::class, 'login']);
Flight::route('POST /logout', [AuthController::class, 'logout']);

Flight::route('GET /verify-email', [VerificationController::class, 'verify']);
Flight::route('GET /verification-required', [VerificationController::class, 'showPending']);
Flight::route('POST /verification-required/resend', [VerificationController::class, 'resend']);

Flight::route('GET /forgot-password', [PasswordController::class, 'showForgot']);
Flight::route('POST /forgot-password', [PasswordController::class, 'sendLink']);
Flight::route('GET /reset-password', [PasswordController::class, 'showReset']);
Flight::route('POST /reset-password', [PasswordController::class, 'reset']);

Flight::route('GET /hello',  [AuthController::class, 'hello']);
// commande withoud login
Flight::route('GET /commandes', [OrderController::class, 'index']);
Flight::group('', function () {
    
    Flight::route('GET /orders', [OrderController::class, 'index']);
    Flight::route('GET /orders/new', [OrderController::class, 'create']);
    Flight::route('POST /orders', [OrderController::class, 'store']);
    Flight::route('GET /orders/@id:[0-9]+/edit', [OrderController::class, 'edit']);
    Flight::route('POST /orders/@id:[0-9]+', [OrderController::class, 'update']);
    Flight::route('POST /orders/@id:[0-9]+/status', [OrderController::class, 'updateStatus']);
    Flight::route('GET /orders/@id:[0-9]+', [OrderController::class, 'show']);
    Flight::route('GET /products', [ProductController::class, 'index']);
    Flight::route('GET /products/@id:[0-9]+', [ProductController::class, 'show']);
    Flight::route('GET /profile', [ProfileController::class, 'show']);
    Flight::route('POST /profile', [ProfileController::class, 'update']);
    Flight::route('GET /profile/edit', [ProfileController::class, 'edit']);
    Flight::route('GET /profile/password', [ProfileController::class, 'editPassword']);
    Flight::route('POST /profile/password', [ProfileController::class, 'updatePassword']);
    Flight::group('', function () {
        Flight::route('GET /dashboard', [DashboardController::class, 'index']);
        Flight::route('GET /users', [UserController::class, 'index']);
        Flight::route('GET /customers', [CustomerController::class, 'index']);
        Flight::route('GET /customers/@id:[0-9]+', [CustomerController::class, 'show']);
        Flight::route('GET /orders/@id:[0-9]+/cancel', [OrderController::class, 'confirmCancel']);
        Flight::route('POST /orders/@id:[0-9]+/cancel', [OrderController::class, 'cancel']);
        Flight::route('GET /orders/@id:[0-9]+/delete', [OrderController::class, 'confirmDelete']);
        Flight::route('POST /orders/@id:[0-9]+/delete', [OrderController::class, 'destroy']);
        Flight::route('GET /customers/new', [CustomerController::class, 'create']);
        Flight::route('POST /customers', [CustomerController::class, 'store']);
        Flight::route('GET /customers/@id:[0-9]+/edit', [CustomerController::class, 'edit']);
        Flight::route('POST /customers/@id:[0-9]+/delete', [CustomerController::class, 'destroy']);
        Flight::route('POST /customers/@id:[0-9]+', [CustomerController::class, 'update']);
        Flight::route('GET /products/new', [ProductController::class, 'create']);
        Flight::route('POST /products', [ProductController::class, 'store']);
        Flight::route('GET /products/@id:[0-9]+/edit', [ProductController::class, 'edit']);
        Flight::route('POST /products/@id:[0-9]+', [ProductController::class, 'update']);
        Flight::route('GET /products/@id:[0-9]+/delete', [ProductController::class, 'confirmDelete']);
        Flight::route('POST /products/@id:[0-9]+/delete', [ProductController::class, 'destroy']);
    }, [new RoleMiddleware('gestionnaire')]);

    Flight::group('', function () {
        Flight::route('GET /users', [UserController::class, 'index']);
        Flight::route('GET /customers', [CustomerController::class, 'index']);
        Flight::route('GET /customers/@id:[0-9]+', [CustomerController::class, 'show']);
        Flight::route('GET /customers/new', [CustomerController::class, 'create']);
        Flight::route('POST /customers', [CustomerController::class, 'store']);
        Flight::route('GET /customers/@id:[0-9]+/edit', [CustomerController::class, 'edit']);
        Flight::route('POST /customers/@id:[0-9]+/delete', [CustomerController::class, 'destroy']);
        Flight::route('POST /customers/@id:[0-9]+', [CustomerController::class, 'update']);
        Flight::route('GET /products/new', [ProductController::class, 'create']);
        Flight::route('POST /products', [ProductController::class, 'store']);
        Flight::route('GET /products/@id:[0-9]+/edit', [ProductController::class, 'edit']);
        Flight::route('POST /products/@id:[0-9]+', [ProductController::class, 'update']);
        Flight::route('GET /admin/trash', [TrashController::class, 'index']);
        Flight::route('GET /admin/trash/@type:[a-z]+/@id:[0-9]+/delete', [TrashController::class, 'confirm']);
        Flight::route('POST /admin/trash/@type:[a-z]+/@id:[0-9]+/delete', [TrashController::class, 'destroy']);
    }, [new RoleMiddleware('admin')]);
}, [new AuthMiddleware()]);
