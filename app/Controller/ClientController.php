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
        $page = max(1, (int) ($this->app->request()->query->page ?? 1));
        $totalPages = max(1, (int) ceil($this->clients->countClients() / $perPage));
        $page = min($page, $totalPages);

        $this->app->render('clients/liste', [
            'clients' => $this->clients->getClients($perPage, ($page - 1) * $perPage),
            'page' => $page,
            'totalPages' => $totalPages,
            'updated' => (string) ($this->app->request()->query->updated ?? '') === '1',
            'deleted' => (string) ($this->app->request()->query->deleted ?? '') === '1',
            'deleteError' => (string) ($this->app->request()->query->delete_error ?? '') === 'appointments',
            'csrfToken' => $this->getCsrfToken(),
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
        if (!$this->hasValidCsrfToken($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Jeton de securite invalide.', false);
            return;
        }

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
        $data = $this->app->request()->data;
        if (!$this->hasValidCsrfToken($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Jeton de securite invalide.', false);
            return;
        }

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
            'csrfToken' => $this->getCsrfToken(),
            'sidebarRole' => (string) $this->session->get('user_role'),
            'activeNav' => 'clients',
        ]);
    }

    private function getCsrfToken(): string
    {
        $token = $this->session->get('csrf_token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf_token', $token);
        }

        return $token;
    }

    /** @param mixed $token */
    private function hasValidCsrfToken($token): bool
    {
        $savedToken = $this->session->get('csrf_token');

        return is_string($token)
            && is_string($savedToken)
            && hash_equals($savedToken, $token);
    }
}
