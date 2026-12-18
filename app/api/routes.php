<?php

declare(strict_types=1);

/**
 * API routes (v1).
 *
 * @var \flight\net\Router $router
 */

use App\api\v1\RendezVousControllerV1;
use flight\net\Router;

$router->group('/api/v1', function (Router $router) {
    $router->get('/rendezvous', [RendezVousControllerV1::class, 'lister']);
    $router->get('/rendezvous/@id', [RendezVousControllerV1::class, 'lire']);
});
