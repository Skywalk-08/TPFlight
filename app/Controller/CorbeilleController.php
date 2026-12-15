<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\ClientModel;
use App\Model\ServiceModel;
use App\Traits\CsrfTrait;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class CorbeilleController
{
    use CsrfTrait;

    private Engine $app;
    private SimplePdo $db;
    private ClientModel $clients;
    private ServiceModel $services;
    private Session $sessionPerson;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->clients = new ClientModel($db);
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
        if (!in_array($this->sessionPerson->get('user_role'), ['admin', 'praticien', 'secretaire'], true)) {
            $this->app->halt(403, 'Accès interdit.', false);
            return;
        }

        $perPage = 10;
        $page = max(1, (int) ($this->app->request()->query->page ?? 1));
        $search = substr(trim((string) ($this->app->request()->query->q ?? '')), 0, 100);
        $sort = (string) ($this->app->request()->query->sort ?? 'nom');
        $direction = strtolower((string) ($this->app->request()->query->direction ?? 'asc')) === 'desc' ? 'desc' : 'asc';

        $deletedClients = $this->clients->getDeletedClients($perPage, ($page - 1) * $perPage, $sort, $direction, $search);
        $totalDeletedClients = $this->clients->countDeletedClients($search);
        $totalPagesClients = max(1, (int) ceil($totalDeletedClients / $perPage));
        $page = min($page, $totalPagesClients);

        $deletedServices = $this->services->findDeleted($sort, $direction, $search);

        $message = $this->sessionPerson->get('corbeille_message');
        $this->sessionPerson->delete('corbeille_message');
        $error = $this->sessionPerson->get('corbeille_error');
        $this->sessionPerson->delete('corbeille_error');

        $this->app->render('corbeille/index', [
            'deletedClients' => $deletedClients,
            'totalDeletedClients' => $totalDeletedClients,
            'totalPagesClients' => $totalPagesClients,
            'page' => $page,
            'deletedServices' => $deletedServices,
            'search' => $search,
            'sort' => $sort,
            'direction' => $direction,
            'sidebarRole' => (string) $this->sessionPerson->get('user_role'),
            'activeNav' => 'corbeille',
            'csrfToken' => $this->getCsrfToken(),
            'message' => is_string($message) ? $message : null,
            'error' => is_string($error) ? $error : null,
        ]);
    }

    public function restoreClient(string $id): void
    {
        $this->requireCsrfToken();

        if (!in_array($this->sessionPerson->get('user_role'), ['admin', 'praticien', 'secretaire'], true)) {
            $this->app->halt(403, 'Accès interdit.', false);
            return;
        }
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->notFound();
            return;
        }

        $actorUserId = (int) $this->sessionPerson->get('user_id');
        if ($this->clients->restoreClient((int) $id, $actorUserId)) {
            $this->sessionPerson->set('corbeille_message', 'Le client a été restauré.');
        } else {
            $this->sessionPerson->set('corbeille_error', 'Le client n’a pas pu être restauré.');
        }
        $this->app->redirect('/corbeille');
    }

    public function restoreService(string $id): void
    {
        $this->requireCsrfToken();

        if (!in_array($this->sessionPerson->get('user_role'), ['admin', 'praticien', 'secretaire'], true)) {
            $this->app->halt(403, 'Accès interdit.', false);
            return;
        }
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->notFound();
            return;
        }

        $actorUserId = (int) $this->sessionPerson->get('user_id');
        if ($this->services->restore((int) $id, $actorUserId)) {
            $this->sessionPerson->set('corbeille_message', 'Le service a été restauré.');
        } else {
            $this->sessionPerson->set('corbeille_error', 'Le service n’a pas pu être restauré.');
        }
        $this->app->redirect('/corbeille');
    }

    public function hardDeleteClient(string $id): void
    {
        $this->requireCsrfToken();

        $role = $this->sessionPerson->get('user_role');
        if ($role !== 'admin') {
            $this->app->halt(403, 'Réservé à l’administrateur.', false);
            return;
        }
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->notFound();
            return;
        }

        $actorUserId = (int) $this->sessionPerson->get('user_id');
        if ($this->clients->hardDeleteClient((int) $id, $actorUserId)) {
            $this->sessionPerson->set('corbeille_message', 'Le client a été supprimé définitivement.');
        } else {
            $this->sessionPerson->set('corbeille_error', 'Le client n’a pas pu être supprimé définitivement.');
        }
        $this->app->redirect('/corbeille');
    }

    public function hardDeleteService(string $id): void
    {
        $this->requireCsrfToken();

        $role = $this->sessionPerson->get('user_role');
        if ($role !== 'admin') {
            $this->app->halt(403, 'Réservé à l’administrateur.', false);
            return;
        }
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->notFound();
            return;
        }

        $actorUserId = (int) $this->sessionPerson->get('user_id');
        if ($this->services->hardDelete((int) $id, $actorUserId)) {
            $this->sessionPerson->set('corbeille_message', 'Le service a été supprimé définitivement.');
        } else {
            $this->sessionPerson->set('corbeille_error', 'Le service n’a pas pu être supprimé définitivement.');
        }
        $this->app->redirect('/corbeille');
    }
}
