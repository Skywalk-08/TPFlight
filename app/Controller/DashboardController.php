<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\Session;

class DashboardController
{
    private Engine $app;
    private Session $session;

    public function __construct(Engine $app, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
    }

    public function admin(): void
    {
        $this->renderForRole('admin', 'dashboard/admin');
    }

    public function secretaire(): void
    {
        $this->renderForRole('secretaire', 'dashboard/secretaire');
    }

    public function praticien(): void
    {
        $this->renderForRole('praticien', 'dashboard/praticien');
    }

    private function renderForRole(string $role, string $view): void
    {
        if (empty($this->session->get('user_id'))) {
            $this->app->redirect('/auth/login');
            return;
        }

        if ($this->session->get('user_role') !== $role) {
            $this->app->halt(403, 'Accès interdit.', false);
            return;
        }

        $this->app->render($view);
    }
}
