<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

class ClientsAccessMiddleware
{
    private $app;
    private $session;

    public function __construct(Engine $app, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
    }

    /** @param array<string,mixed> $params */
    public function before(array $params): bool
    {
        if (empty($this->session->get('user_id'))) {
            $this->app->redirect('/auth/login');
            return false;
        }

        $role = $this->session->get('user_role');
        if (!in_array($role, ['admin', 'praticien', 'secretaire', 'client'], true)) {
            $this->app->halt(403, 'Accès interdit.', false);
            return false;
        }

        return true;
    }
}
