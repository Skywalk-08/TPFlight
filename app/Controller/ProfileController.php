<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use App\Utils\EmailSender;
use App\Traits\CsrfTrait;
use App\Utils\Translator;
use App\Model\UserPreferenceModel;
use App\Model\UtilisateurModel;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class ProfileController
{
    use CsrfTrait;

    private Engine $app;
    private SimplePdo $db;
    private UtilisateurModel $users;
    private Session $session;
    private ?Config $config;
    private ?EmailSender $emailSender;

    public function __construct(Engine $app, SimplePdo $db, Session $session, ?Config $config = null, ?EmailSender $emailSender = null)
    {
        $this->app = $app;
        $this->db = $db;
        $this->users = new UtilisateurModel($db);
        $this->session = $session;
        $this->config = $config;
        $this->emailSender = $emailSender;
    }

    protected function getSession(): Session
    {
        return $this->session;
    }

    public function index(): void
    {
        $user = $this->currentUser();
        if ($user === null) {
            return;
        }

        $successMessage = $this->session->get('profile_success');
        $this->session->delete('profile_success');

        $this->renderProfile($user, [], [], is_string($successMessage) ? $successMessage : null);
    }

    public function update(): void
    {
        $data = $this->app->request()->data;
        if (!$this->hasValidCsrfToken($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Jeton de sécurité invalide.', false);
            return;
        }

        $user = $this->currentUser();
        if ($user === null) {
            return;
        }

        // Only these profile fields are read. Any submitted role is ignored.
        $values = [
            'nom' => trim((string) ($data->nom ?? '')),
            'prenom' => trim((string) ($data->prenom ?? '')),
            'email' => trim((string) ($data->email ?? '')),
        ];
        $errors = [];
        foreach (['nom', 'prenom'] as $field) {
            if ($values[$field] === '') {
                $errors[$field] = 'Ce champ est obligatoire.';
            } elseif (strlen($values[$field]) > 50) {
                $errors[$field] = 'Ce champ ne doit pas dépasser 50 caractères.';
            }
        }
        if ($values['email'] === '' || filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        } elseif (strlen($values['email']) > 100) {
            $errors['email'] = 'L’adresse e-mail ne doit pas dépasser 100 caractères.';
        } elseif ($this->users->emailExistsForAnotherUser($values['email'], (int) $user->id)) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }

        if ($values['email'] === '' || filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        } elseif (strlen($values['email']) > 100) {
            $errors['email'] = 'L’adresse e-mail ne doit pas dépasser 100 caractères.';
        } elseif ($this->users->emailExistsForAnotherUser($values['email'], (int) $user->id)) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }

        if ($errors !== []) {
            $this->renderProfile($user, $errors, [], null, $values);
            return;
        }

        if ($values['email'] !== (string) $user->email) {
            // Require current email verified before allowing change
            if (empty($user->email_verified_at)) {
                $this->renderProfile($user, ['email' => 'Veuillez d’abord vérifier votre adresse e-mail actuelle.'], [], null, $values);
                return;
            }
            $token = bin2hex(random_bytes(32));
            $expiresAt = (new \DateTimeImmutable('+24 hours'))->format('Y-m-d H:i:s');
            // update pending via ActiveRecord
            $u = $this->users->findActiveById((int)$user->id);
            $u->pending_email = $values['email'];
            $u->pending_email_verification_token_hash = hash('sha256', $token);
            $u->pending_email_verification_expires_at = $expiresAt;
            $u->save();
            // keep name/prenom update
            $this->users->updateProfile((int)$user->id, $values['nom'], $values['prenom'], (string)$user->email);
            // send verification to new email
            if ($this->emailSender !== null && $this->config !== null) {
                try {
                    $publicUrl = rtrim((string)$this->config->get('app.url',''), '/');
                    $url = $publicUrl . '/profile/verify-email-change?token=' . rawurlencode($token);
                    $this->emailSender->send($values['email'], 'Vérifiez votre nouvelle adresse e-mail', 'Lien: '.$url, 'Lien: '.$url);
                } catch (\Throwable $e) {}
            }
            $this->session->set('profile_success', 'Un e-mail de vérification a été envoyé à la nouvelle adresse.');
            $this->app->redirect('/profile');
            return;
        }

        try {
            $this->users->updateProfile((int) $user->id, $values['nom'], $values['prenom'], $values['email']);
        } catch (\Throwable $exception) {
            $this->renderProfile($user, [], ['profile' => 'La mise à jour du profil a échoué. Réessayez.'], null, $values);
            return;
        }

        $this->session->set('profile_success', 'Votre profil a été mis à jour.');
        $this->app->redirect('/profile');
    }

    public function updatePassword(): void
    {
        $data = $this->app->request()->data;
        if (!$this->hasValidCsrfToken($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Jeton de sécurité invalide.', false);
            return;
        }

        $user = $this->currentUser();
        if ($user === null) {
            return;
        }

        $oldPassword = (string) ($data->ancien_mot_de_passe ?? '');
        $newPassword = (string) ($data->nouveau_mot_de_passe ?? '');
        $confirmation = (string) ($data->confirmation_mot_de_passe ?? '');
        $errors = [];

        if (!password_verify($oldPassword, (string) $user->mot_de_passe)) {
            $errors['ancien_mot_de_passe'] = 'L’ancien mot de passe est incorrect.';
        }
        if (strlen($newPassword) < 8) {
            $errors['nouveau_mot_de_passe'] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        }
        if ($newPassword !== $confirmation) {
            $errors['confirmation_mot_de_passe'] = 'Les deux nouveaux mots de passe ne correspondent pas.';
        }

        if ($errors !== []) {
            $this->renderProfile($user, [], $errors);
            return;
        }

        try {
            $this->users->updatePassword((int) $user->id, password_hash($newPassword, PASSWORD_DEFAULT));
        } catch (\Throwable $exception) {
            $this->renderProfile($user, [], ['password' => 'Le mot de passe n’a pas pu être modifié. Réessayez.']);
            return;
        }

        $this->session->set('profile_success', 'Votre mot de passe a été modifié.');
        $this->app->redirect('/profile');
    }

    public function updatePreferences(): void
    {
        $data = $this->app->request()->data;
        if (!$this->hasValidCsrfToken($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Jeton de sécurité invalide.', false);
            return;
        }

        $user = $this->currentUser();
        if ($user === null) {
            return;
        }

        $locale = Translator::normalize(trim((string) ($data->langue ?? Translator::DEFAULT_LOCALE)));
        $notifications = isset($data->notifications) ? '1' : '0';

        $preferences = new UserPreferenceModel($this->db);
        $preferences->setValue((int) $user->id, 'langue', $locale);
        $preferences->setValue((int) $user->id, 'notifications', $notifications);

        $this->session->set('profile_success', 'Vos préférences ont été enregistrées.');
        $this->app->redirect('/profile');
    }

    public function verifyEmailChange(): void
    {
        $token = (string) ($this->app->request()->query->token ?? '');
        if (preg_match('/\A[a-f0-9]{64}\z/', $token) !== 1) {
            $this->app->halt(400, 'Lien invalide.', false);
            return;
        }
        $verified = $this->users->verifyPendingEmailToken(hash('sha256', $token), (new \DateTimeImmutable())->format('Y-m-d H:i:s'));
        if ($verified) {
            $this->session->set('profile_success', 'Votre adresse e-mail a été mise à jour.');
        }
        $this->app->redirect('/profile');
    }
    private function currentUser(): ?UtilisateurModel
    {
        $userId = (int) $this->session->get('user_id');
        $user = $userId > 0 ? $this->users->findActiveById($userId) : null;
        if ($user === null) {
            $this->app->notFound();
            return null;
        }

        return $user;
    }

    /**
     * @return array<string, string|null>
     */
    private function safePreferences(int $userId): array
    {
        try {
            return (new UserPreferenceModel($this->db))->getAllForUser($userId);
        } catch (\Throwable $exception) {
            return [];
        }
    }

    /**
     * @param array<string, string> $profileErrors
     * @param array<string, string> $passwordErrors
     * @param array<string, string>|null $values
     */
    private function renderProfile(
        UtilisateurModel $user,
        array $profileErrors,
        array $passwordErrors,
        ?string $successMessage = null,
        ?array $values = null
    ): void {
        $this->app->render('profile/index', [
            'user' => $user,
            'values' => $values ?? [
                'nom' => (string) $user->nom,
                'prenom' => (string) $user->prenom,
                'email' => (string) $user->email,
            ],
            'profileErrors' => $profileErrors,
            'passwordErrors' => $passwordErrors,
            'successMessage' => $successMessage,
            'csrfToken' => $this->getCsrfToken(),
            'preferences' => $this->safePreferences((int) $user->id),
            'sidebarRole' => (string) $this->session->get('user_role'),
            'activeNav' => 'profile',
        ]);
    }
}
