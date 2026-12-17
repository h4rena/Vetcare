<?php

require_once __DIR__ . '/v1/CommandeControllerV1.php';
require_once __DIR__ . '/Reponse.php';


Flight::group('/api/v1', function () {
    Flight::route('GET /commandes', [CommandeControllerV1::class, 'lister']);
    Flight::route('GET /commandes/@id:[0-9]+', [CommandeControllerV1::class, 'lire']);
});