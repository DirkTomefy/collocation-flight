<?php

use App\api\v1\CommandeControllerV1;
use App\api\v2\CommandeControllerV2;
use App\api\DeprecationMiddleware;

Flight::group('/api/v1', function () {
    Flight::route('GET /commandes',      [CommandeControllerV1::class, 'lister']);
   
    Flight::route('GET /commandes/@id',  [CommandeControllerV1::class, 'lire']);
    Flight::route('POST /commandes',      [CommandeControllerV1::class, 'ajouter']);
    Flight::route('PUT /commandes/@id',      [CommandeControllerV1::class, 'modifier']);
    Flight::route('DELETE /commandes/@id',      [CommandeControllerV1::class, 'supprimer']);
}, [new DeprecationMiddleware()]);


Flight::group('/api/v2', function () {
    Flight::route('GET /commandes',      [CommandeControllerV2::class, 'lister']);
    Flight::route('GET /commandes/@id',  [CommandeControllerV2::class, 'lire']);
});