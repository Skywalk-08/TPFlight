<?php

declare(strict_types=1);

namespace App\api\v1;

use App\Model\RendezVousModel;
use flight\database\SimplePdo;
use flight\Engine;

class RendezVousControllerV1
{
    private Engine $app;
    private SimplePdo $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function lister(): void
    {
        $rendezVous = (new RendezVousModel($this->db))->findAll();
        $this->app->json($rendezVous);
    }

    public function lire(string $id): void
    {
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->notFoundJson('Rendez-vous introuvable.');
            return;
        }

        $rdv = (new RendezVousModel($this->db))->find((int) $id);
        if (!$rdv->isHydrated()) {
            $this->notFoundJson('Rendez-vous non trouvé.');
            return;
        }

        $this->app->json($rdv);
    }

    private function notFoundJson(string $message): void
    {
        $this->app->response()
            ->status(404)
            ->header('Content-Type', 'application/json')
            ->write(json_encode(['message' => $message]));
    }
}
