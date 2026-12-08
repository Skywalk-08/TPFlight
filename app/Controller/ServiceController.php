<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\ServiceModel;
use flight\database\SimplePdo;
use flight\Engine;

class ServiceController
{
    private Engine $app;
    private SimplePdo $db;
    private ServiceModel $services;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
        $this->services = new ServiceModel($db);
    }

    public function index(): void
    {
        $this->app->render('services/index', ['services' => $this->services->findAllWithCategory()]);
    }

    public function details(string $id): void
    {
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->notFound();
            return;
        }
        $service = $this->services->findByIdWithCategory((int) $id);
        if ($service === null) {
            $this->app->notFound();
            return;
        }
        $this->app->render('services/details', ['service' => $service]);
    }

    public function create(): void
    {
        if ($this->app->request()->method === 'POST') {
            $this->saveService(new ServiceModel($this->db));
            return;
        }
        $this->renderForm(null, null, null);
    }

    public function edit(string $id): void
    {
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->notFound();
            return;
        }
        $service = (new ServiceModel($this->db))->find((int) $id);
        if (!$service->isHydrated()) {
            $this->app->notFound();
            return;
        }
        if ($this->app->request()->method === 'POST') {
            $this->saveService($service);
            return;
        }
        $this->renderForm($service, null, null);
    }

    private function saveService(ServiceModel $service): void
    {
        $data = $this->app->request()->data;
        $values = [
            'libelle' => trim((string) ($data->libelle ?? '')),
            'prix' => trim((string) ($data->prix ?? '')),
            'categorie_id' => trim((string) ($data->categorie_id ?? '')),
        ];

        $prix = filter_var($values['prix'], FILTER_VALIDATE_FLOAT);
        $categorieId = filter_var($values['categorie_id'], FILTER_VALIDATE_INT);
        if ($values['libelle'] === '' || strlen($values['libelle']) > 50 || $prix === false || $prix < 0
            || $categorieId === false || !$this->services->categoryExists((int) $categorieId)) {
            $this->renderForm($service, $values, 'Vérifiez le nom, le prix et la catégorie.');
            return;
        }

        $service->libelle = $values['libelle'];
        $service->prix = (float) $prix;
        $service->categorie_id = (int) $categorieId;
        $service->save();
        $this->app->redirect('/services');
    }

    private function renderForm($service, ?array $values, ?string $error): void
    {
        $values = $values ?? [
            'libelle' => (string) ($service->libelle ?? ''),
            'prix' => (string) ($service->prix ?? ''),
            'categorie_id' => (string) ($service->categorie_id ?? ''),
        ];
        $this->app->render('services/form', [
            'service' => $service,
            'values' => $values,
            'categories' => $this->services->categories(),
            'error' => $error,
        ]);
    }
}
