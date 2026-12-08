<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\ClientModel;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class ClientController
{
    private $app;
    private $db;
    private $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }

    public function index(): void
    {
        if ($this->session->get('user_role') === 'client') {
            $this->dashboard();
            return;
        }

        $parPage = 2;
        $pagedmd = (int) ($this->app->request()->query->page ?? 1);
        $page = max(1, $pagedmd);

        $totalClients = (new ClientModel($this->db))
            ->eq('role_id', 'client')
            ->count();
        $totalPages = max(1, (int) ceil($totalClients / $parPage));
        $page = min($page, $totalPages);

        $clients = (new ClientModel($this->db))
            ->eq('role_id', 'client')
            ->order('nom asc, prenom asc, id asc')
            ->limit($parPage)
            ->offset(($page - 1) * $parPage)
            ->with('fiche')
            ->findAll();

        $this->app->render('clients/liste', [
            'clients' => $clients,
            'page' => $page,
            'totalPages' => $totalPages,
        ]);
    }

    public function dashboard(): void
    {
        $client = (new ClientModel($this->db))
            ->eq('role_id', 'client')
            ->eq('id', (int) $this->session->get('user_id'))
            ->with('fiche')
            ->find();

        if (!$client->isHydrated()) {
            $this->app->notFound();
            return;
        }

        $fiche = $client->fiche;
        if ($fiche !== null && !$fiche->isHydrated()) {
            $fiche = null;
        }

        $this->app->render('clients/dashboard', [
            'client' => $client,
            'fiche' => $fiche,
        ]);
    }

    public function clientDetails(string $id): void
    {
        if (ctype_digit($id) === false || (int) $id < 1) {
            $this->app->notFound();
            return;
        }

        if (
            $this->session->get('user_role') === 'client'
            && (int) $this->session->get('user_id') !== (int) $id
        ) {
            $this->app->halt(403, 'Accès interdit.', false);
            return;
        }

        $client = (new ClientModel($this->db))
            ->eq('role_id', 'client')
            ->eq('id', (int) $id)
            ->with('fiche')
            ->find();

        if (!$client->isHydrated() || !$client->fiche->isHydrated()) {
            $this->app->notFound();
            return;
        }

        $this->app->render('clients/details', [
            'client' => $client,
        ]);
    }

}
