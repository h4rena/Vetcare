<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\AuthController;
use App\Controller\ConsultationController;
use App\Controller\CustomerController;
use App\Controller\DashboardController;
use App\Controller\HomeController;
use App\Controller\OrderController;
use App\Controller\PostController;
use App\Controller\ProductController;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/home', [HomeController::class, 'index']);

    // Posts demo requires SimplePdo (PostController). Skip when DB is disabled.
    if (DatabaseFactory::isEnabled($config)) {
        $router->get('/dashboard', [DashboardController::class, 'index']);

        // $router->get('/posts', [PostController::class, 'index']);
        // $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);

        // $router->group('/api', function (Router $router) {
        //     $router->get('/posts', [PostController::class, 'apiIndex']);
        //     $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        // });

        // Listes (require DB)
        $router->get('/clients', [CustomerController::class, 'index']);
        $router->get('/clients/nouveau', [CustomerController::class, 'create']);
        $router->post('/clients', [CustomerController::class, 'store']);
        $router->get('/clients/@id:[0-9]+/modifier', [CustomerController::class, 'edit']);
        $router->post('/clients/@id:[0-9]+', [CustomerController::class, 'update']);
        $router->get('/clients/@id:[0-9]+', [CustomerController::class, 'show']);
        $router->get('/produits', [ProductController::class, 'index']);
        $router->get('/commandes', [OrderController::class, 'index']);

        // Auth routes (require DB)
        $router->get('/connexion', [AuthController::class, 'connexion']);
        $router->post('/connexion', [AuthController::class, 'traiterConnexion']);
        $router->get('/inscription', [AuthController::class, 'inscription']);
        $router->post('/inscription', [AuthController::class, 'traiterInscription']);
        $router->post('/deconnexion', [AuthController::class, 'deconnexion']);

        $router->get('/mot-de-passe-oublie', [AuthController::class, 'motDePasseOublie']);
        $router->post('/mot-de-passe-oublie', [AuthController::class, 'traiterMotDePasseOublie']);
        $router->get('/reinitialisation/@token', [AuthController::class, 'reinitialiser']);
        $router->post('/reinitialisation', [AuthController::class, 'traiterReinitialisation']);

        // Profil du compte connecté
        $router->get('/profil', [AuthController::class, 'profil']);
        $router->post('/profil', [AuthController::class, 'traiterProfil']);
        $router->post('/profil/mot-de-passe', [AuthController::class, 'traiterMotDePasseProfil']);

        // Demande de consultation publique (sans compte obligatoire)
        $router->get('/consultations', [ConsultationController::class, 'create']);
        $router->post('/consultations', [ConsultationController::class, 'store']);
        $router->get('/consultations/merci', [ConsultationController::class, 'confirmation']);
    }
}, [SecurityHeadersMiddleware::class]);

$app->map('notFound', function () use ($app): void {
    // Apply security headers on 404 responses as well.
    (new SecurityHeadersMiddleware($app))->before([]);
    $app->response()->clearBody();
    $app->response()->status(404);
    $app->render('errors/404');
});

// Erreurs inattendues : page dédiée, sans aucune trace technique.
$app->map('error', function (\Throwable $exception) use ($app): void {
    error_log('Application error: ' . $exception->getMessage());
    (new SecurityHeadersMiddleware($app))->before([]);
    $app->response()->clearBody();
    $app->response()->status(500);
    $app->render('errors/500');
    $app->response()->send();
});
