<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\ClientModel;
use flight\database\SimplePdo;
use flight\Engine;

class ClientController
{
    private $app;
    private $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function index(): void
    {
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

    public function clientDetails(string $id): void
    {
        if (ctype_digit($id) === false || (int) $id < 1) {
            $this->app->notFound();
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
