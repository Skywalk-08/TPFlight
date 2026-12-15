<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\ClientModel;
use App\Model\AuditLogModel;
use App\Traits\CsrfTrait;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class ClientController
{
    use CsrfTrait;

    private Engine $app;
    private SimplePdo $db;
    private ClientModel $clients;
    private Session $sessionPerson;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->clients = new ClientModel($db);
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
        if ($this->sessionPerson->get('user_role') === 'client') {
            $this->dashboard();
            return;
        }

        $perPage = 10;
        $sortColumns = ['nom', 'prenom', 'email', 'genre', 'age', 'description'];
        $requestedSort = (string) ($this->app->request()->query->sort ?? 'nom');
        $sort = in_array($requestedSort, $sortColumns, true) ? $requestedSort : 'nom';
        $direction = strtolower((string) ($this->app->request()->query->direction ?? 'asc')) === 'desc' ? 'desc' : 'asc';
        $page = max(1, (int) ($this->app->request()->query->page ?? 1));
        $search = substr(trim((string) ($this->app->request()->query->q ?? '')), 0, 100);
        $genre = strtolower((string) ($this->app->request()->query->genre ?? ''));
        $genreFilter = in_array($genre, ['femme', 'homme', 'autre'], true) ? $genre : '';
        $minAge = filter_var($this->app->request()->query->min_age ?? null, FILTER_VALIDATE_INT);
        $maxAge = filter_var($this->app->request()->query->max_age ?? null, FILTER_VALIDATE_INT);
        $minAge = $minAge !== false && $minAge >= 0 && $minAge <= 120 ? $minAge : null;
        $maxAge = $maxAge !== false && $maxAge >= 0 && $maxAge <= 120 ? $maxAge : null;
        if ($minAge !== null && $maxAge !== null && $minAge > $maxAge) {
            [$minAge, $maxAge] = [$maxAge, $minAge];
        }
        $totalPages = max(1, (int) ceil($this->clients->countClients($genreFilter ?: null, $minAge, $maxAge, $search) / $perPage));
        $page = min($page, $totalPages);

        $this->app->render('clients/liste', [
            'clients' => $this->clients->getClients($perPage, ($page - 1) * $perPage, $sort, $direction, $genreFilter ?: null, $minAge, $maxAge, $search),
            'page' => $page,
            'csrfToken' => $this->getCsrfToken(),
            'totalPages' => $totalPages,
            'sort' => $sort,
            'direction' => $direction,
            'genreFilter' => $genreFilter,
            'minAge' => $minAge,
            'maxAge' => $maxAge,
            'search' => $search,
            'updated' => (string) ($this->app->request()->query->updated ?? '') === '1',
            'deleted' => (string) ($this->app->request()->query->deleted ?? '') === '1',
            'deleteError' => (string) ($this->app->request()->query->delete_error ?? '') === 'appointments',
            'sidebarRole' => (string) $this->sessionPerson->get('user_role'),
            'activeNav' => 'clients',
        ]);
    }

    public function dashboard(): void
    {
        $client = $this->clients->getClientById((int) $this->sessionPerson->get('user_id'));
        if ($client === null) {
            $this->app->notFound();
            return;
        }

        $successMessage = $this->sessionPerson->get('flash_success');
        $this->sessionPerson->delete('flash_success');

        $this->app->render('clients/dashboard', [
            'client' => $client,
            'fiche' => $client,
            'successMessage' => is_string($successMessage) ? $successMessage : null,
            'sidebarRole' => 'client',
            'activeNav' => 'dashboard',
        ]);
    }

    public function clientDetails(string $id): void
    {
        $client = $this->findClient($id);
        if ($client === null) {
            $this->app->notFound();
            return;
        }

        if ($this->isAnotherClient($id)) {
            $this->app->halt(403, 'Accès interdit.', false);
            return;
        }

        $this->app->render('clients/details', [
            'client' => $client,
            'sidebarRole' => (string) $this->sessionPerson->get('user_role'),
            'activeNav' => 'clients',
        ]);
    }

    public function edit(string $id): void
    {
        $client = $this->findClient($id);
        if ($client === null) {
            $this->app->notFound();
            return;
        }

        if ($this->isAnotherClient($id)) {
            $this->app->halt(403, 'Accès interdit.', false);
            return;
        }

        $this->renderEditForm($client, $client);
    }

    public function update(string $id): void
    {
        $this->requireCsrfToken();

        $data = $this->app->request()->data;
        $client = $this->findClient($id);
        if ($client === null) {
            $this->app->notFound();
            return;
        }

        if ($this->isAnotherClient($id)) {
            $this->app->halt(403, 'Accès interdit.', false);
            return;
        }

        $old = [
            'nom' => trim((string) ($data->nom ?? '')),
            'prenom' => trim((string) ($data->prenom ?? '')),
            'email' => trim((string) ($data->email ?? '')),
            'genre' => trim((string) ($data->genre ?? '')),
            'date_naissance' => trim((string) ($data->date_naissance ?? '')),
            'description' => trim((string) ($data->description ?? '')),
        ];
        $errors = [];
        foreach (['nom', 'prenom'] as $field) {
            if ($old[$field] === '') {
                $errors[$field] = 'Ce champ est obligatoire.';
            } elseif (strlen($old[$field]) > 50) {
                $errors[$field] = 'Ce champ ne doit pas dépasser 50 caractères.';
            }
        }
        if ($old['email'] === '') {
            $errors['email'] = 'Saisissez une adresse e-mail.';
        } elseif (filter_var($old['email'], FILTER_VALIDATE_EMAIL) === false || strlen($old['email']) > 100) {
            $errors['email'] = 'Saisissez une adresse e-mail valide de 100 caractères maximum.';
        }
        $genreLabels = ['homme' => 'Homme', 'femme' => 'Femme', 'autre' => 'Autre'];
        $old['genre'] = $genreLabels[strtolower($old['genre'])] ?? $old['genre'];
        if (!in_array($old['genre'], array_values($genreLabels), true)) {
            $errors['genre'] = 'Sélectionnez un genre valide.';
        }
        $birthDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $old['date_naissance']);
        $birthDateErrors = \DateTimeImmutable::getLastErrors();
        if ($birthDate === false || ($birthDateErrors !== false && ($birthDateErrors['warning_count'] > 0 || $birthDateErrors['error_count'] > 0)) || $birthDate->format('Y-m-d') !== $old['date_naissance']) {
            $errors['date_naissance'] = 'Saisissez une date de naissance valide.';
        }
        if (strlen($old['description']) > 2000) {
            $errors['description'] = 'La description ne doit pas dépasser 2000 caractères.';
        }

        if ($errors !== []) {
            $this->renderEditForm($client, $old, $errors);
            return;
        }

        if ($this->clients->emailExists($old['email'], (int) $client['id'])) {
            $this->renderEditForm($client, $old, ['email' => 'Cette adresse e-mail est déjà utilisée.']);
            return;
        }

        try {
            $this->clients->updateClient((int) $client['id'], $old);
        } catch (\Throwable $exception) {
            $this->renderEditForm($client, $old, [], 'Les modifications n’ont pas pu être enregistrées. Réessayez.');
            return;
        }
        $this->app->redirect('/clients?updated=1');
    }

    public function delete(string $id): void
    {
        $this->requireCsrfToken();

        if ($this->sessionPerson->get('user_role') === 'client') {
            $this->app->halt(403, 'Acces interdit.', false);
            return;
        }

        $client = $this->findClient($id);
        if ($client === null) {
            $this->app->notFound();
            return;
        }

        if (!$this->clients->deleteClient((int) $client['id'])) {
            $this->app->redirect('/clients?delete_error=appointments');
            return;
        }

        (new AuditLogModel($this->db))->recordDeletion(
            (int) $this->sessionPerson->get('user_id'),
            'client',
            (int) $client['id'],
            false
        );

        $this->app->redirect('/clients?deleted=1');
    }

    /** @return array<string, mixed>|null */
    private function findClient(string $id): ?array
    {
        if (ctype_digit($id) === false || (int) $id < 1) {
            return null;
        }

        return $this->clients->getClientById((int) $id);
    }

    private function isAnotherClient(string $id): bool
    {
        return $this->sessionPerson->get('user_role') === 'client'
            && (int) $this->sessionPerson->get('user_id') !== (int) $id;
    }

    /**
     * @param array<string, mixed> $client
     * @param array<string, mixed> $old
     */
    private function renderEditForm(array $client, array $old, array $errors = [], ?string $formError = null): void
    {
        $genreLabels = ['homme' => 'Homme', 'femme' => 'Femme', 'autre' => 'Autre'];
        $old['genre'] = $genreLabels[strtolower((string) ($old['genre'] ?? ''))] ?? ($old['genre'] ?? '');
        $this->app->render('clients/modifier', [
            'client' => $client,
            'old' => $old,
            'errors' => $errors,
            'formError' => $formError,
            'csrfToken' => $this->getCsrfToken(),
            'sidebarRole' => (string) $this->sessionPerson->get('user_role'),
            'activeNav' => 'clients',
        ]);
    }
}
