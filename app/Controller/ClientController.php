<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\ClientModel;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class ClientController
{
    private Engine $app;
    private ClientModel $clients;
    private Session $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->clients = new ClientModel($db);
        $this->session = $session;
    }

    public function index(): void
    {
        if ($this->session->get('user_role') === 'client') {
            $this->dashboard();
            return;
        }

        $perPage = 2;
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
            'sidebarRole' => (string) $this->session->get('user_role'),
            'activeNav' => 'clients',
        ]);
    }

    public function dashboard(): void
    {
        $client = $this->clients->getClientById((int) $this->session->get('user_id'));
        if ($client === null) {
            $this->app->notFound();
            return;
        }

        $this->app->render('clients/dashboard', [
            'client' => $client,
            'fiche' => $client,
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
            'sidebarRole' => (string) $this->session->get('user_role'),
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

        if (
            $old['nom'] === ''
            || $old['prenom'] === ''
            || filter_var($old['email'], FILTER_VALIDATE_EMAIL) === false
            || $old['genre'] === ''
            || $old['date_naissance'] === ''
        ) {
            $this->renderEditForm($client, $old, 'Veuillez remplir correctement les champs obligatoires.');
            return;
        }

        if ($this->clients->emailExists($old['email'], (int) $client['id'])) {
            $this->renderEditForm($client, $old, 'Cette adresse e-mail est deja utilisee.');
            return;
        }

        $this->clients->updateClient((int) $client['id'], $old);
        $this->app->redirect('/clients?updated=1');
    }

    public function delete(string $id): void
    {
        if ($this->session->get('user_role') === 'client') {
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
        return $this->session->get('user_role') === 'client'
            && (int) $this->session->get('user_id') !== (int) $id;
    }

    /**
     * @param array<string, mixed> $client
     * @param array<string, mixed> $old
     */
    private function renderEditForm(array $client, array $old, ?string $error = null): void
    {
        $this->app->render('clients/modifier', [
            'client' => $client,
            'old' => $old,
            'error' => $error,
            'sidebarRole' => (string) $this->session->get('user_role'),
            'activeNav' => 'clients',
        ]);
    }
}
