<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

class AuthenticatedMiddleware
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

        return true;
    }
}
