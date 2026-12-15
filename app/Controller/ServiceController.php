<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\ServiceModel;
use App\Model\AuditLogModel;
use App\Traits\CsrfTrait;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class ServiceController
{
    use CsrfTrait;

    private Engine $app;
    private SimplePdo $db;
    private ServiceModel $services;
    private Session $sessionPerson;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->services = new ServiceModel($db);
        $this->sessionPerson = $session;
    }

    public function setSession(Session $session): void
    {
        $this->sessionPerson = $session;
    }

    protected function getSession(): Session
    {
        return $this->sessionPerson;
    }

    public function index(): void
    {
        if (!$this->authorize(['client', 'secretaire', 'admin', 'praticien'])) {
            return;
        }
        $sortColumns = ['categorie', 'libelle', 'prix'];
        $requestedSort = (string) ($this->app->request()->query->sort ?? 'categorie');
        $sort = in_array($requestedSort, $sortColumns, true) ? $requestedSort : 'categorie';
        $direction = strtolower((string) ($this->app->request()->query->direction ?? 'asc')) === 'desc' ? 'desc' : 'asc';
        $search = substr(trim((string) ($this->app->request()->query->q ?? '')), 0, 100);
        $categories = $this->services->categories();
        $categoryId = filter_var($this->app->request()->query->categorie_id ?? null, FILTER_VALIDATE_INT);
        $categoryId = $categoryId !== false && $this->services->categoryExists((int) $categoryId)
            ? (int) $categoryId
            : null;
        $minPrice = filter_var($this->app->request()->query->min_price ?? null, FILTER_VALIDATE_FLOAT);
        $maxPrice = filter_var($this->app->request()->query->max_price ?? null, FILTER_VALIDATE_FLOAT);
        $minPrice = $minPrice !== false && $minPrice >= 0 ? $minPrice : null;
        $maxPrice = $maxPrice !== false && $maxPrice >= 0 ? $maxPrice : null;
        if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
            [$minPrice, $maxPrice] = [$maxPrice, $minPrice];
        }
        $successMessage = $this->sessionPerson->get('service_flash_success');
        $this->sessionPerson->delete('service_flash_success');

        $this->app->render('services/index', [
            'services' => $this->services->findAllWithCategory($sort, $direction, $categoryId, $minPrice, $maxPrice, $search),
            'categories' => $categories,
            'categoryId' => $categoryId,
            'minPrice' => $minPrice,
            'maxPrice' => $maxPrice,
            'search' => $search,
            'canWrite' => $this->canWrite(),
            'sort' => $sort,
            'direction' => $direction,
            'deleted' => (string) ($this->app->request()->query->deleted ?? '') === '1',
            'deleteError' => (string) ($this->app->request()->query->delete_error ?? '') === 'appointments',
            'successMessage' => is_string($successMessage) ? $successMessage : null,
            'sidebarRole' => (string) $this->sessionPerson->get('user_role'),
            'activeNav' => 'services',
            'csrfToken' => $this->getCsrfToken(),
        ]);
    }

    public function details(string $id): void
    {
        if (!$this->authorize(['client', 'secretaire', 'admin', 'praticien'])) {
            return;
        }
        if (!ctype_digit($id) || (int) $id < 1) {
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
            'canWrite' => $this->canWrite(),
            'sidebarRole' => (string) $this->sessionPerson->get('user_role'),
            'activeNav' => 'services',
            'csrfToken' => $this->getCsrfToken(),
        ]);
    }

    public function create(): void
    {
        if (!$this->authorize(['admin', 'praticien'])) {
            return;
        }
        if ($this->app->request()->method === 'POST') {
            $this->saveService(new ServiceModel($this->db));
            return;
        }
        $this->renderForm(null, null);
    }

    public function edit(string $id): void
    {
        if (!$this->authorize(['admin', 'praticien'])) {
            return;
        }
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
        $this->renderForm($service, null);
    }

    public function delete(string $id): void
    {
        $this->requireCsrfToken();

        if (!$this->authorize(['admin', 'praticien'])) {
            return;
        }
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->notFound();
            return;
        }

        $serviceModel = new ServiceModel($this->db);
        $service = $serviceModel->find((int) $id);
        if (!$service->isHydrated()) {
            $this->app->notFound();
            return;
        }
        if ($this->services->hasAppointments((int) $id)) {
            $this->app->redirect('/services?delete_error=appointments');
            return;
        }

        if ($serviceModel->softDelete((int) $id)) {
            (new AuditLogModel($this->db))->recordDeletion(
                (int) $this->sessionPerson->get('user_id'),
                'service',
                (int) $id,
                false
            );
        }
        $this->app->redirect('/services?deleted=1');
    }

    /** @param array<int, string> $roles */
    private function authorize(array $roles): bool
    {
        if (empty($this->sessionPerson->get('user_id'))) {
            $this->app->redirect('/auth/login');
            return false;
        }
        if (!in_array($this->sessionPerson->get('user_role'), $roles, true)) {
            $this->app->halt(403, 'Accès interdit.', false);
            return false;
        }
        return true;
    }

    private function canWrite(): bool
    {
        return in_array($this->sessionPerson->get('user_role'), ['admin', 'praticien'], true);
    }

private function saveService(ServiceModel $service): void
    {
        $this->requireCsrfToken();

        $data = $this->app->request()->data;
        $values = [
            'libelle' => trim((string) ($data->libelle ?? '')),
            'prix' => trim((string) ($data->prix ?? '')),
            'categorie_id' => trim((string) ($data->categorie_id ?? '')),
        ];

        $prix = filter_var($values['prix'], FILTER_VALIDATE_FLOAT);
        $categorieId = filter_var($values['categorie_id'], FILTER_VALIDATE_INT);
        $errors = [];
        if ($values['libelle'] === '') {
            $errors['libelle'] = 'Saisissez le nom du service.';
        } elseif (strlen($values['libelle']) > 50) {
            $errors['libelle'] = 'Le nom ne doit pas dépasser 50 caractères.';
        }
        if ($values['prix'] === '' || $prix === false || $prix < 0) {
            $errors['prix'] = 'Saisissez un prix valide, égal ou supérieur à zéro.';
        }
        if ($categorieId === false || !$this->services->categoryExists((int) $categorieId)) {
            $errors['categorie_id'] = 'Sélectionnez une catégorie valide.';
        }
        if ($errors !== []) {
            $this->renderForm($service, $values, $errors);
            return;
        }

        $isNew = !$service->isHydrated();
        $service->libelle = $values['libelle'];
        $service->prix = (float) $prix;
        $service->categorie_id = (int) $categorieId;
        try {
            $service->save();
        } catch (\Throwable $exception) {
            $this->renderForm($service, $values, [], 'Le service n\'a pas pu être enregistré. Réessayez.');
            return;
        }
        $this->sessionPerson->set(
            'service_flash_success',
            $isNew ? 'Le service a été créé avec succès.' : 'Le service a été modifié avec succès.'
        );
        $this->app->redirect('/services');
    }

    private function renderForm($service, ?array $values, array $errors = [], ?string $formError = null): void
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
            'errors' => $errors,
            'formError' => $formError,
            'csrfToken' => $this->getCsrfToken(),
            'sidebarRole' => (string) $this->sessionPerson->get('user_role'),
            'activeNav' => 'services',
        ]);
    }
}
