<?php

declare(strict_types=1);

namespace App\Traits;

use flight\Session;

trait CsrfTrait
{
    abstract protected function getSession(): Session;

    private function getCsrfToken(): string
    {
        $session = $this->getSession();
        $token = $session->get('csrf_token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $session->set('csrf_token', $token);
        }

        return $token;
    }

    /** @param mixed $token */
    private function hasValidCsrfToken($token): bool
    {
        $session = $this->getSession();
        $savedToken = $session->get('csrf_token');

        return is_string($token)
            && is_string($savedToken)
            && hash_equals($savedToken, $token);
    }

    protected function requireCsrfToken(): void
    {
        $data = $this->app->request()->data;
        if (!$this->hasValidCsrfToken($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Jeton de sécurité invalide.', false);
        }
    }
}