<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine<object> $app
 * @var \App\Utils\Config $config
 */

use App\Controller\ClientController;
use App\Controller\AuthController;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config) {
    $router->get('/clients', [ClientController::class, "index"]);
    $router->get('/clients/@id', [ClientController::class, "clientDetails"]);
    $router->get('/', [AuthController::class, "login"]);
    $router->get('/auth/logout', [AuthController::class, "logout"]);
    $router->get('/auth/login', [AuthController::class, "login"]);
    $router->post('/auth/login', [AuthController::class, "login"]);
    $router->get('/auth/inscription', [AuthController::class, "inscription"]);
    $router->post('/auth/inscription', [AuthController::class, "inscription"]);
});
