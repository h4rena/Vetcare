<?php

use App\Controller\ApiNegotiationController;

require_once __DIR__ . '/v1/CommandeControllerV1.php';
require_once __DIR__ . '/v2/CommandeControllerV2.php';
require_once __DIR__ . '/DeprecationMiddleware.php';
require_once __DIR__ . '/Reponse.php';


Flight::group('/api/v1', function () {
    Flight::route('GET /commandes', [CommandeControllerV1::class, 'lister']);
    Flight::route('GET /commandes/@id:[0-9]+', [CommandeControllerV1::class, 'lire']);
    Flight::route('POST /commandes', [CommandeControllerV1::class, 'creer']);
    Flight::route('PUT /commandes/@id:[0-9]+', [CommandeControllerV1::class, 'modifier']);
    Flight::route('DELETE /commandes/@id:[0-9]+', [CommandeControllerV1::class, 'supprimer']);
}, [DeprecationMiddleware::class]);

Flight::group('/api/v2', function () {
    Flight::route('GET /commandes', [CommandeControllerV2::class, 'lister']);
    Flight::route('GET /commandes/@id:[0-9]+', [CommandeControllerV2::class, 'lire']);
    Flight::route('POST /commandes', [CommandeControllerV2::class, 'creer']);
    Flight::route('PUT /commandes/@id:[0-9]+', [CommandeControllerV2::class, 'modifier']);
    Flight::route('DELETE /commandes/@id:[0-9]+', [CommandeControllerV2::class, 'supprimer']);
});

// Same endpoints without a version in the URL: Accept header decides the format.
// application/vnd.vetcare.v1+json -> v1, application/vnd.vetcare.v2+json -> v2,
// application/json / */* -> v2 (stable default), anything else -> 406.
Flight::group('/api', function () {
    Flight::route('GET /commandes', [ApiNegotiationController::class, 'lister']);
    Flight::route('GET /commandes/@id:[0-9]+', [ApiNegotiationController::class, 'lire']);
    Flight::route('POST /commandes', [ApiNegotiationController::class, 'creer']);
    Flight::route('PUT /commandes/@id:[0-9]+', [ApiNegotiationController::class, 'modifier']);
    Flight::route('DELETE /commandes/@id:[0-9]+', [ApiNegotiationController::class, 'supprimer']);
});