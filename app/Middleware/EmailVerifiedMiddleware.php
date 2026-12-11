<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Model\UtilisateurModel;
use flight\Engine;
use flight\Session;

class EmailVerifiedMiddleware
{
    private Engine $app;
    private Session $session;
    private UtilisateurModel $users;

    public function __construct(Engine $app, Session $session, \flight\database\SimplePdo $db)
    {
        $this->app = $app;
        $this->session = $session;
        $this->users = new UtilisateurModel($db);
    }

    /** @param array<string,mixed> $params */
    public function before(array $params): bool
    {
        if ($this->session->get('user_role') !== 'client') {
            return true;
        }

        $userId = filter_var($this->session->get('user_id'), FILTER_VALIDATE_INT);
        $user = $userId === false ? null : $this->users->findActiveById((int) $userId);
        if ($user !== null && !empty($user->email_verified_at)) {
            return true;
        }

        $this->session->clear();
        $this->app->redirect('/auth/login?verification_required=1');

        return false;
    }
}
