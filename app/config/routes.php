<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine<object> $app
 * @var \App\Utils\Config $config
 */

use App\Controller\ClientController;
use App\Controller\CorbeilleController;
use App\Controller\AdminAuditLogController;
use App\Controller\AuthController;
use App\Controller\DashboardController;
use App\Controller\AssetController;
use App\Controller\ProfileController;
use App\Controller\RendezVousController;
use App\Controller\ServiceController;
use App\Middleware\AuthenticatedMiddleware;
use App\Middleware\ClientAccessMiddleware;
use App\Middleware\ClientsAccessMiddleware;
use App\Middleware\EmailVerifiedMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config) {
    $router->get('/services/new', [ServiceController::class, 'create']);
    $router->post('/services/new', [ServiceController::class, 'create']);
    $router->get('/services/@id/edit', [ServiceController::class, 'edit']);
    $router->post('/services/@id/edit', [ServiceController::class, 'edit']);
    $router->post('/services/@id/delete', [ServiceController::class, 'delete']);
    $router->get('/services/@id', [ServiceController::class, 'details']);
    $router->get('/services', [ServiceController::class, 'index']);

    $router->group('/rendez-vous', function (Router $router) {
        $router->get('', [RendezVousController::class, 'index']);
        $router->get('/@id/status', [RendezVousController::class, 'statusGet']);
        $router->post('/@id/status', [RendezVousController::class, 'changeStatus']);
    }, [AuthenticatedMiddleware::class, EmailVerifiedMiddleware::class]);

    $router->group('/rendez-vous', function (Router $router) {
        $router->get('/booking', [RendezVousController::class, 'booking']);
        $router->post('/booking', [RendezVousController::class, 'booking']);
    }, [ClientAccessMiddleware::class, EmailVerifiedMiddleware::class]);

    $router->group('/rendez-vous', function (Router $router) {
        $router->get('/@id', [RendezVousController::class, 'details']);
    }, [AuthenticatedMiddleware::class, EmailVerifiedMiddleware::class]);

    $router->get('/', [AuthController::class, "login"]);
    $router->get('/auth/login', [AuthController::class, "login"]);
    $router->post('/auth/login', [AuthController::class, "login"]);
    $router->get('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
    $router->post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
    $router->get('/auth/reset-password', [AuthController::class, 'resetPassword']);
    $router->post('/auth/reset-password', [AuthController::class, 'resetPassword']);
    $router->get('/auth/inscription', [AuthController::class, "inscription"]);
    $router->post('/auth/inscription', [AuthController::class, "inscription"]);
    $router->get('/auth/verify-email', [AuthController::class, 'verifyEmail']);
    $router->get('/auth/resend-verification', [AuthController::class, 'resendVerification']);
    $router->post('/auth/resend-verification', [AuthController::class, 'resendVerification']);

    $router->group('/admin', function (Router $router) {
        $router->get('/journal', [AdminAuditLogController::class, 'index']);
    }, [AuthenticatedMiddleware::class]);

    $router->group('/corbeille', function (Router $router) {
        $router->get('', [CorbeilleController::class, 'index']);
        $router->post('/@id/restore', [CorbeilleController::class, 'restoreClient']);
        $router->post('/service/@id/restore', [CorbeilleController::class, 'restoreService']);
        $router->post('/@id/delete', [CorbeilleController::class, 'hardDeleteClient']);
        $router->post('/service/@id/delete', [CorbeilleController::class, 'hardDeleteService']);
    }, [AuthenticatedMiddleware::class, EmailVerifiedMiddleware::class]);

    $router->group('', function (Router $router) {
        $router->get('/admin/dashboard', [DashboardController::class, 'admin']);
        $router->get('/secretaire/dashboard', [DashboardController::class, 'secretaire']);
        $router->get('/praticien/dashboard', [DashboardController::class, 'praticien']);
    }, [AuthenticatedMiddleware::class, EmailVerifiedMiddleware::class]);

    $router->group('/profile', function (Router $router) {
        $router->get('', [ProfileController::class, 'index']);
        $router->post('', [ProfileController::class, 'update']);
        $router->post('/password', [ProfileController::class, 'updatePassword']);
        $router->post('/preferences', [ProfileController::class, 'updatePreferences']);
        $router->get('/verify-email-change', [ProfileController::class, 'verifyEmailChange']);
    }, [AuthenticatedMiddleware::class, EmailVerifiedMiddleware::class]);

    $router->group('/clients', function (Router $router) {
        $router->get('/dashboard', [ClientController::class, 'dashboard']);
    }, [ClientAccessMiddleware::class, EmailVerifiedMiddleware::class]);

    $router->group('/clients', function (Router $router) {
        $router->get('', [ClientController::class, 'index']);
        $router->get('/@id/edit', [ClientController::class, 'edit']);
        $router->post('/@id/edit', [ClientController::class, 'update']);
        $router->post('/@id/delete', [ClientController::class, 'delete']);
        $router->get('/@id', [ClientController::class, 'clientDetails']);
    }, [ClientsAccessMiddleware::class, EmailVerifiedMiddleware::class]);

    $router->group('/auth', function (Router $router) {
        $router->get('/logout', [AuthController::class, 'logout']);
    }, [AuthenticatedMiddleware::class]);
});
