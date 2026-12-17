<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\ApiDocsController;
use App\Controller\ApiVersionsController;
use App\Controller\AuthController;
use App\Controller\AnimalController;
use App\Controller\CartController;
use App\Controller\ConsultationController;
use App\Controller\ConsultationManagementController;
use App\Controller\CustomerController;
use App\Controller\DashboardController;
use App\Controller\HomeController;
use App\Controller\OrderController;
use App\Controller\PreferencesController;
use App\Controller\PostController;
use App\Controller\ProductController;
use App\Controller\StockController;
use App\Controller\TrashController;
use App\Controller\UserController;
use App\Controller\AuditLogController;
use App\Middleware\SecurityHeadersMiddleware;
use App\Middleware\AdminAccessMiddleware;
use App\Middleware\ListAccessMiddleware;
use App\Middleware\ManagerAccessMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

require_once dirname(__DIR__) . '/api/v1/CommandeControllerV1.php';

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/home', [HomeController::class, 'index']);

    // API meta: version catalogue + Swagger UI (works even when DB is disabled).
    $router->get('/api', [ApiVersionsController::class, 'index']);
    $router->get('/docs/api', [ApiDocsController::class, 'index']);

    // Posts demo requires SimplePdo (PostController). Skip when DB is disabled.
    if (DatabaseFactory::isEnabled($config)) {
        $router->group('', function (Router $router) {
            $router->get('/clients', [CustomerController::class, 'index']);
            $router->get('/clients/@id:[0-9]+', [CustomerController::class, 'show']);

            // Commandes (TP webservice) : même source que /api/v1/commandes (table commandes)
            $router->get('/commandes', [\CommandeControllerV1::class, 'index']);
            $router->get('/commandes/nouveau', [\CommandeControllerV1::class, 'create']);
            $router->post('/commandes', [\CommandeControllerV1::class, 'store']);
            $router->get('/commandes/@id:[0-9]+', [\CommandeControllerV1::class, 'showPage']);

            // Gestion des demandes de consultation : gestionnaire et admin.
            $router->get('/gestion/consultations', [ConsultationManagementController::class, 'index']);
            $router->get('/gestion/consultations/@id:[0-9]+', [ConsultationManagementController::class, 'show']);
            $router->post('/gestion/consultations/@id:[0-9]+/statut', [ConsultationManagementController::class, 'updateStatus']);
        }, [ManagerAccessMiddleware::class]);

        $router->group('', function (Router $router) {
            $router->get('/animaux', [AnimalController::class, 'index']);
        }, [ListAccessMiddleware::class]);

        // $router->get('/posts', [PostController::class, 'index']);
        // $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);

        // $router->group('/api', function (Router $router) {
        //     $router->get('/posts', [PostController::class, 'apiIndex']);
        //     $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        // });

        // Création et modification des clients : gestionnaire et admin.
        $router->group('', function (Router $router) {
            $router->get('/clients/nouveau', [CustomerController::class, 'create']);
            $router->post('/clients', [CustomerController::class, 'store']);
            $router->get('/clients/@id:[0-9]+/modifier', [CustomerController::class, 'edit']);
            $router->post('/clients/@id:[0-9]+', [CustomerController::class, 'update']);
            $router->post('/animaux/@id:[0-9]+/supprimer', [AnimalController::class, 'softDelete']);
            $router->get('/gestion/stock', [StockController::class, 'index']);
            $router->post('/gestion/stock/@id:[0-9]+', [StockController::class, 'update']);
            $router->get('/produits/nouveau', [ProductController::class, 'create']);
            $router->post('/produits', [ProductController::class, 'store']);
        }, [ManagerAccessMiddleware::class]);

        // Toutes les suppressions et la gestion des comptes sont réservées à l'admin.
        $router->group('', function (Router $router) {
            $router->get('/dashboard', [DashboardController::class, 'index']);
            $router->get('/utilisateurs', [UserController::class, 'index']);
            $router->post('/utilisateurs/@id:[0-9]+/role', [UserController::class, 'updateRole']);
            $router->get('/admin/journal', [AuditLogController::class, 'index']);
            $router->get('/corbeille', [TrashController::class, 'index']);
            $router->post('/corbeille/@type/@id:[0-9]+/restaurer', [TrashController::class, 'restore']);
            $router->post('/corbeille/@type/@id:[0-9]+/supprimer-definitivement', [TrashController::class, 'hardDelete']);
            $router->post('/clients/@id:[0-9]+/supprimer', [CustomerController::class, 'softDelete']);
            $router->post('/clients/@id:[0-9]+/supprimer-definitivement', [CustomerController::class, 'hardDelete']);
            $router->post('/animaux/@id:[0-9]+/supprimer-definitivement', [AnimalController::class, 'hardDelete']);
            $router->post('/commandes/@id:[0-9]+/supprimer-definitivement', [OrderController::class, 'hardDelete']);
        }, [AdminAccessMiddleware::class]);
        $router->get('/images/products/@filename', [ProductController::class, 'image']);
        $router->get('/produits', [ProductController::class, 'index']);
        $router->get('/produits/@id:[0-9]+', [ProductController::class, 'show']);

        // Panier et finalisation d'achat accessibles avec ou sans compte.
        $router->get('/panier', [CartController::class, 'index']);
        $router->post('/panier/ajouter/@id:[0-9]+', [CartController::class, 'add']);
        $router->post('/panier/@id:[0-9]+/quantite', [CartController::class, 'update']);
        $router->post('/panier/@id:[0-9]+/retirer', [CartController::class, 'remove']);
        $router->get('/panier/commande', [CartController::class, 'checkout']);
        $router->post('/panier/commande', [CartController::class, 'submitCheckout']);
        $router->get('/panier/confirmation', [CartController::class, 'confirmation']);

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

        $router->get('/verification-email/@token', [AuthController::class, 'verifierEmail']);
        $router->post('/verification-email/renvoyer', [AuthController::class, 'renvoyerVerification']);

        // Profil du compte connecté
        $router->get('/profil', [AuthController::class, 'profil']);
        $router->post('/profil', [AuthController::class, 'traiterProfil']);
        $router->post('/profil/mot-de-passe', [AuthController::class, 'traiterMotDePasseProfil']);
        $router->get('/preferences', [PreferencesController::class, 'index']);
        $router->post('/preferences', [PreferencesController::class, 'save']);

        // Demande de consultation publique (sans compte obligatoire)
        $router->get('/consultations', [ConsultationController::class, 'create']);
        $router->post('/consultations', [ConsultationController::class, 'store']);
        $router->get('/consultations/merci', [ConsultationController::class, 'confirmation']);
        $router->get('/consultations/suivi', [ConsultationController::class, 'suivi']);
        $router->post('/consultations/suivi', [ConsultationController::class, 'lookup']);

        
    }
}, [SecurityHeadersMiddleware::class]);

// Erreurs inattendues : page dédiée, sans aucune trace technique.
$app->map('error', function (\Throwable $exception) use ($app): void {
    error_log('Application error: ' . $exception->getMessage());
    (new SecurityHeadersMiddleware($app))->before([]);
    $app->response()->clearBody();
    $app->response()->status(500);
    $app->render('errors/500');
    $app->response()->send();
});

Flight::map('notFound', function (): void {
    (new SecurityHeadersMiddleware(Flight::app()))->before([]);
    Flight::response()->clearBody();

    $url = Flight::request()->url;
    if ($url === '/api/v2' || str_starts_with($url, '/api/v2/')) {
        Flight::json([
            'erreur' => [
                'code' => 'NOT_FOUND',
                'message' => 'Route introuvable.',
                'champs' => (object) [],
            ],
        ], 404);
        return;
    }

    if (str_starts_with($url, '/api')) {
        Reponse::erreur('Route introuvable', 404);
        return;
    }

    Flight::response()->status(404);
    Flight::render('errors/404');
});
