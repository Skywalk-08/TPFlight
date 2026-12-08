<?php

declare(strict_types=1);

namespace app\Controller;

use app\Model\ServiceModel;
use flight\database\SimplePdo;
use flight\Engine;

class ServiceController
{
    private Engine $app;
    private ServiceModel $services;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->services = new ServiceModel($db);
    }

    public function index(): void
    {
        $this->app->render('services/index', [
            'services' => $this->services->findAllWithCategory(),
        ]);
    }

    public function details(string $id): void
    {
        if (ctype_digit($id) === false || (int) $id < 1) {
            $this->app->notFound();
            return;
        }

        $service = $this->services->findByIdWithCategory((int) $id);
        if ($service === null) {
            $this->app->notFound();
            return;
        }

        $this->app->render('services/details', [
            'service' => $service,
        ]);
    }
}
