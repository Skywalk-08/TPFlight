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
        $clients = (new ClientModel($this->db))
            ->eq('role_id', 'client')
            ->with('fiche')
            ->findAll();

        $this->app->renderPhp('clients/liste', [
            'clients' => $clients,
        ]);
    }
    
}
