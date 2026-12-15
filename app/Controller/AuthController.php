<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\UtilisateurModel;
use App\Model\FicheClientModel;
use App\Model\AuditLogModel;
use App\Model\PasswordResetTokenModel;
use App\Model\PasswordResetRequestModel;
use App\Utils\Config;
use App\Utils\EmailSender;
use App\Traits\CsrfTrait;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class AuthController
{
    use CsrfTrait;

    private Engine $app;
    private SimplePdo $db;
    private UtilisateurModel $utilisateurModel;
    private Session $sessionPerson;
    private Config $config;
    private EmailSender $emailSender;

    public function __construct(
        Engine $app,
        SimplePdo $db,
        Session $session,
        Config $config,
        EmailSender $emailSender
    ) {
        $this->app = $app;
        $this->db = $db;
        $this->utilisateurModel = new UtilisateurModel($db);
        $this->sessionPerson = $session;
        $this->config = $config;
        $this->emailSender = $emailSender;
    }

    public function setSession(Session $session): void
    {
        $this->sessionPerson = $session;
    }

    protected function getSession(): Session
    {
        return $this->sessionPerson;
    }

    public function login(): void
    {
        if ($this->app->request()->method === 'POST') {
            $this->requireCsrfToken();

            $email = trim($this->app->request()->data->email ?? '');
            $mot_de_passe = trim($this->app->request()->data->mot_de_passe ?? '');
            $errors = [];

            if ($email === '') {
                $errors['email'] = 'Veuillez saisir votre adresse e-mail.';
            } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $errors['email'] = 'Saisissez une adresse e-mail valide.';
            }
            if ($mot_de_passe === '') {
                $errors['mot_de_passe'] = 'Veuillez saisir votre mot de passe.';
            }
            if ($errors !== []) {
                $this->app->render('auth/login', ['errors' => $errors, 'values' => ['email' => $email], 'csrfToken' => $this->getCsrfToken()]);
                return;
            }

            $utilisateur = (new UtilisateurModel($this->db))->findActiveByEmail($email);

            if (!$utilisateur || !password_verify($mot_de_passe, $utilisateur->mot_de_passe)) {
                (new AuditLogModel($this->db))->recordLoginFailure(
                    $utilisateur === null ? null : (int) $utilisateur->id
                );
                $this->app->render('auth/login', [
                    'errors' => ['mot_de_passe' => 'Adresse e-mail ou mot de passe incorrect.'],
                    'values' => ['email' => $email],
                    'csrfToken' => $this->getCsrfToken(),
                ]);
                return;
            }

            if ($utilisateur->role_id === 'client' && empty($utilisateur->email_verified_at)) {
                $this->app->render('auth/login', [
                    'errors' => [],
                    'values' => ['email' => $email],
                    'csrfToken' => $this->getCsrfToken(),
                    'verificationRequired' => true,
                ]);
                return;
            }

            $this->sessionPerson->set('user_id', $utilisateur->id);
            $this->sessionPerson->set('user_role', $utilisateur->role_id);

            $dashboardByRole = [
                'admin' => '/admin/dashboard',
                'secretaire' => '/secretaire/dashboard',
                'praticien' => '/praticien/dashboard',
                'client' => '/clients/dashboard',
            ];
            $this->app->redirect($dashboardByRole[$utilisateur->role_id] ?? '/auth/login');
        } else {
            $loggedOut = (string) ($this->app->request()->query->logged_out ?? '') === '1';
            $verificationRequired = (string) ($this->app->request()->query->verification_required ?? '') === '1';
            $verificationPending = (string) ($this->app->request()->query->verification_pending ?? '') === '1';
            $this->app->render('auth/login', [
                'errors' => [],
                'values' => ['email' => ''],
                'loggedOut' => $loggedOut,
                'verificationRequired' => $verificationRequired,
                'verificationPending' => $verificationPending,
                'csrfToken' => $this->getCsrfToken(),
            ]);
        }
    }

    public function logout(): void
    {
        $this->sessionPerson->clear();
        $this->app->redirect('/auth/login?logged_out=1');
    }

    public function forgotPassword(): void
    {
        $email = '';
        $errors = [];
        $message = '';

        if ($this->app->request()->method === 'POST') {
            $this->requireCsrfToken();
            $email = trim($this->app->request()->data->email ?? '');

            if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $errors['email'] = 'Saisissez une adresse e-mail valide.';
            } else {
                $now = new \DateTimeImmutable();
                $requestModel = new PasswordResetRequestModel($this->db);
                $emailHash = hash('sha256', strtolower($email));
                $limited = $requestModel->wasRequestedRecently(
                    $emailHash,
                    $now->modify('-15 minutes')->format('Y-m-d H:i:s')
                );

                if (!$limited) {
                    $requestModel->record($emailHash, $now->format('Y-m-d H:i:s'));
                    $user = $this->utilisateurModel->findActiveByEmail($email);
                    if ($user !== null) {
                        $token = bin2hex(random_bytes(32));
                        $expiresAt = $now->modify('+1 hour')->format('Y-m-d H:i:s');
                        (new PasswordResetTokenModel($this->db))->store((int) $user->id, hash('sha256', $token), $expiresAt);

                        try {
                            $publicUrl = $this->publicApplicationUrl();
                            $resetUrl = $publicUrl . '/auth/reset-password?token=' . urlencode($token);
                            $this->emailSender->send(
                                $email,
                                'Réinitialisation de votre mot de passe',
                                $this->buildPasswordResetEmailHtml($resetUrl),
                                $this->buildPasswordResetEmailText($resetUrl)
                            );
                        } catch (\RuntimeException $exception) {
                            error_log('Failed to send password reset email: ' . $exception->getMessage());
                        }
                    }
                }

                $message = 'Si un compte correspond à cette adresse, un e-mail de réinitialisation a été envoyé.';
            }
        }

        $this->app->render('auth/forgot-password', [
            'email' => $email,
            'errors' => $errors,
            'message' => $message,
            'csrfToken' => $this->getCsrfToken(),
        ]);
    }

    public function resetPassword(): void
    {
        $request = $this->app->request();
        $token = (string) ($request->method === 'POST'
            ? ($request->data->token ?? '')
            : ($request->query->token ?? ''));
        $errors = [];
        $success = '';
        $resetToken = $this->findValidResetToken($token);

        if ($request->method === 'POST') {
            $this->requireCsrfToken();

            if ($resetToken === null) {
                $errors['token'] = 'Ce lien est invalide ou a expiré.';
            } elseif ($this->utilisateurModel->findActiveById((int) $resetToken->user_id) === null) {
                $errors['token'] = 'Ce lien est invalide ou a expiré.';
            } else {
                $password = (string) ($request->data->mot_de_passe ?? '');
                $confirmation = (string) ($request->data->confirmation ?? '');
                if (strlen($password) < 8) {
                    $errors['mot_de_passe'] = 'Le mot de passe doit contenir au moins 8 caractères.';
                }
                if ($password !== $confirmation) {
                    $errors['confirmation'] = 'Les deux mots de passe ne correspondent pas.';
                }

                if ($errors === []) {
                    $this->db->transaction(function () use ($resetToken, $password): void {
                        $this->utilisateurModel->updatePassword(
                            (int) $resetToken->user_id,
                            password_hash($password, PASSWORD_DEFAULT)
                        );
                        (new PasswordResetTokenModel($this->db))->deleteToken((int) $resetToken->id);
                    });
                    $token = '';
                    $success = 'Votre mot de passe a été modifié. Vous pouvez vous connecter.';
                }
            }
        } elseif ($resetToken === null) {
            $errors['token'] = 'Ce lien est invalide ou a expiré.';
        }

        $this->app->render('auth/reset-password', [
            'token' => $token,
            'errors' => $errors,
            'success' => $success,
            'csrfToken' => $this->getCsrfToken(),
        ]);
    }

    private function findValidResetToken(string $token): ?PasswordResetTokenModel
    {
        if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            return null;
        }

        $resetToken = (new PasswordResetTokenModel($this->db))->findByHash(hash('sha256', $token));
        if ($resetToken === null || new \DateTimeImmutable($resetToken->expires_at) <= new \DateTimeImmutable()) {
            return null;
        }

        return $resetToken;
    }

    public function inscription(): void
    {
        if ($this->app->request()->method === 'POST') {
            $this->requireCsrfToken();

            $nom = trim($this->app->request()->data->nom ?? '');
            $prenom = trim($this->app->request()->data->prenom ?? '');
            $email = trim($this->app->request()->data->email ?? '');
            $mot_de_passe = trim($this->app->request()->data->mot_de_passe ?? '');
            $genre = trim($this->app->request()->data->genre ?? '');
            $date_naissance = trim($this->app->request()->data->date_naissance ?? '');
            $description = trim($this->app->request()->data->description ?? '');
            $values = compact('nom', 'prenom', 'email', 'genre', 'date_naissance', 'description');
            $errors = [];

            foreach (['nom' => $nom, 'prenom' => $prenom, 'email' => $email, 'mot_de_passe' => $mot_de_passe,
                'genre' => $genre, 'date_naissance' => $date_naissance, 'description' => $description] as $field => $value) {
                if ($value === '') {
                    $errors[$field] = 'Ce champ est obligatoire.';
                }
            }

            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $errors['email'] = 'Saisissez une adresse e-mail valide.';
            }
            foreach (['nom' => $nom, 'prenom' => $prenom] as $field => $value) {
                if ($value !== '' && strlen($value) > 50) {
                    $errors[$field] = 'Ce champ ne doit pas dépasser 50 caractères.';
                }
            }
            if ($email !== '' && strlen($email) > 100) {
                $errors['email'] = 'L’adresse e-mail ne doit pas dépasser 100 caractères.';
            }
            if ($genre !== '' && !in_array($genre, ['homme', 'femme', 'autre'], true)) {
                $errors['genre'] = 'Sélectionnez une option valide.';
            }
            $birthDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $date_naissance);
            $birthDateErrors = \DateTimeImmutable::getLastErrors();
            if ($date_naissance !== '' && ($birthDate === false || ($birthDateErrors !== false && ($birthDateErrors['warning_count'] > 0 || $birthDateErrors['error_count'] > 0)) || $birthDate->format('Y-m-d') !== $date_naissance)) {
                $errors['date_naissance'] = 'Saisissez une date valide.';
            }
            if (strlen($description) > 2000) {
                $errors['description'] = 'La description ne doit pas dépasser 2000 caractères.';
            }
            if ($errors !== []) {
                $this->app->render('auth/inscription', ['errors' => $errors, 'values' => $values, 'csrfToken' => $this->getCsrfToken()]);
                return;
            }

            if ((new UtilisateurModel($this->db))->emailExists($email)) {
                $this->app->render('auth/inscription', [
                    'errors' => ['email' => 'Cette adresse e-mail est déjà utilisée.'],
                    'values' => $values,
                    'csrfToken' => $this->getCsrfToken(),
                ]);
                return;
            }

            try {
                $publicUrl = $this->publicApplicationUrl();
            } catch (\InvalidArgumentException $exception) {
                $this->app->render('auth/inscription', [
                    'errors' => [],
                    'values' => $values,
                    'formError' => 'La configuration du lien de vérification est invalide.',
                    'csrfToken' => $this->getCsrfToken(),
                ]);
                return;
            }

            $verificationToken = bin2hex(random_bytes(32));
            $verificationExpiresAt = (new \DateTimeImmutable('+24 hours'))->format('Y-m-d H:i:s');

            try {
                $utilisateur = new UtilisateurModel($this->db);
                $utilisateur->nom = $nom;
                $utilisateur->prenom = $prenom;
                $utilisateur->email = $email;
                $utilisateur->email_verification_token_hash = hash('sha256', $verificationToken);
                $utilisateur->email_verification_expires_at = $verificationExpiresAt;
                $utilisateur->mot_de_passe = password_hash($mot_de_passe, PASSWORD_DEFAULT);
                $utilisateur->role_id = 'client';

                $this->db->transaction(function () use ($utilisateur, $genre, $date_naissance, $description): void {
                    $utilisateur->save();

                    $ficheClient = new FicheClientModel($this->db);
                    $ficheClient->role_id = 'client';
                    $ficheClient->client_id = $utilisateur->id;
                    $ficheClient->genre = $genre;
                    $ficheClient->date_naissance = $date_naissance;
                    $ficheClient->description = $description;
                    $ficheClient->save();
                });
            } catch (\Throwable $exception) {
                $this->app->render('auth/inscription', [
                    'errors' => [],
                    'values' => $values,
                    'formError' => 'La création du compte a échoué. Veuillez réessayer.',
                    'csrfToken' => $this->getCsrfToken(),
                ]);
                return;
            }

            $verificationUrl = $publicUrl . '/auth/verify-email?token=' . rawurlencode($verificationToken);
            try {
                $this->emailSender->send(
                    $email,
                    'Vérifiez votre adresse e-mail',
                    $this->buildVerificationEmailHtml($verificationUrl),
                    $this->buildVerificationEmailText($verificationUrl)
                );
            } catch (\RuntimeException $exception) {
                $this->app->render('auth/inscription', [
                    'errors' => [],
                    'values' => $values,
                    'formError' => 'Votre compte a été créé, mais l\'e-mail de vérification n\'a pas pu être envoyé. Veuillez contacter le cabinet.',
                    'csrfToken' => $this->getCsrfToken(),
                ]);
                return;
            }

            $this->app->redirect('/auth/login?verification_pending=1');
        } else {
            $this->app->render('auth/inscription', [
                'errors' => [],
                'values' => ['nom' => '', 'prenom' => '', 'email' => '', 'genre' => '', 'date_naissance' => '', 'description' => ''],
                'csrfToken' => $this->getCsrfToken(),
            ]);
        }
    }

    public function inscriptionForm(): void
    {
        $this->app->render('auth/inscription', [
            'errors' => [],
            'values' => ['nom' => '', 'prenom' => '', 'email' => '', 'genre' => '', 'date_naissance' => '', 'description' => ''],
            'csrfToken' => $this->getCsrfToken(),
        ]);
    }

    public function verifyEmail(): void
    {
        $rawToken = $this->app->request()->query->token ?? '';
        $token = is_string($rawToken) ? $rawToken : '';
        $verified = preg_match('/\A[a-f0-9]{64}\z/', $token) === 1
            && $this->utilisateurModel->verifyEmailToken(
                hash('sha256', $token),
                (new \DateTimeImmutable())->format('Y-m-d H:i:s')
            );

        $this->app->render('auth/login', [
            'errors' => [],
            'values' => ['email' => ''],
            'csrfToken' => $this->getCsrfToken(),
            'verificationResult' => $verified ? 'success' : 'invalid',
        ]);
    }

    public function resendVerification(): void
    {
        $errors = [];
        $values = ['email' => ''];
        $message = null;

        if ($this->app->request()->method === 'POST') {
            $this->requireCsrfToken();

            $rawEmail = $this->app->request()->data->email ?? '';
            $email = is_string($rawEmail) ? trim($rawEmail) : '';
            $values['email'] = $email;

            if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $errors['email'] = 'Saisissez une adresse e-mail valide.';
            } else {
                $message = 'Si un lien a été envoyé, il a été transmis à votre adresse e-mail.';

                $publicUrl = null;
                try {
                    $publicUrl = $this->publicApplicationUrl();
                } catch (\InvalidArgumentException $exception) {
                    error_log('Unable to process an email verification resend request: invalid APP_URL configuration.');
                }

                if ($publicUrl !== null) {
                    $now = new \DateTimeImmutable();
                    $token = bin2hex(random_bytes(32));
                    $expiresAt = $now->modify('+24 hours')->format('Y-m-d H:i:s');
                    $resendAllowedAfter = $now->modify('+23 hours 59 minutes')->format('Y-m-d H:i:s');

                    try {
                        $issued = $this->utilisateurModel->issueEmailVerificationToken(
                            $email,
                            hash('sha256', $token),
                            $expiresAt,
                            $resendAllowedAfter
                        );

                        if ($issued) {
                            $verificationUrl = $publicUrl . '/auth/verify-email?token=' . rawurlencode($token);
                            $this->emailSender->send(
                                $email,
                                'Vérifiez votre adresse e-mail',
                                $this->buildVerificationEmailHtml($verificationUrl),
                                $this->buildVerificationEmailText($verificationUrl)
                            );
                        }
                    } catch (\RuntimeException $exception) {
                        error_log('Unable to process an email verification resend request: ' . $exception->getMessage());
                    }
                }
            }
        }

        $this->app->render('auth/resend-verification', [
            'errors' => $errors,
            'values' => $values,
            'message' => $message,
            'csrfToken' => $this->getCsrfToken(),
        ]);
    }

    private function publicApplicationUrl(): string
    {
        $url = trim((string) $this->config->get('app.url', ''));
        $parts = parse_url($url);
        if (
            $parts === false
            || !isset($parts['scheme'], $parts['host'])
            || !in_array(strtolower((string) $parts['scheme']), ['http', 'https'], true)
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
            || (
                strtolower((string) $parts['scheme']) !== 'https'
                && !in_array(strtolower((string) $parts['host']), ['localhost', '127.0.0.1', '[::1]'], true)
            )
        ) {
            throw new \InvalidArgumentException('app.url must be HTTPS, or HTTP on localhost, without credentials or query parameters.');
        }

        return rtrim($url, '/');
    }

    private function buildVerificationEmailHtml(string $verificationUrl): string
    {
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Vérification de votre adresse e-mail</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="background-color: #f8f9fa; padding: 30px; border-radius: 8px;">
        <h2 style="color: #2c3e50; margin-top: 0;">Vérification de votre adresse e-mail</h2>
        <p>Bonjour,</p>
        <p>Merci de vous être inscrit. Pour activer votre compte, veuillez cliquer sur le lien ci-dessous :</p>
        <p style="text-align: center; margin: 30px 0;">
            <a href="{$verificationUrl}" style="background-color: #3498db; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; display: inline-block;">Vérifier mon adresse e-mail</a>
        </p>
        <p>Ou copiez ce lien dans votre navigateur :</p>
        <p style="word-break: break-all; color: #666; font-size: 14px;">{$verificationUrl}</p>
        <p>Ce lien expirera dans 24 heures.</p>
        <hr style="border: none; border-top: 1px solid #eee; margin: 20px 0;">
        <p style="color: #999; font-size: 12px;">Si vous n'avez pas créé de compte, vous pouvez ignorer cet e-mail.</p>
    </div>
</body>
</html>
HTML;
    }

    private function buildVerificationEmailText(string $verificationUrl): string
    {
        return <<<TEXT
Vérification de votre adresse e-mail

Bonjour,

Merci de vous être inscrit. Pour activer votre compte, veuillez cliquer sur le lien ci-dessous :

{$verificationUrl}

Ce lien expirera dans 24 heures.

Si vous n'avez pas créé de compte, vous pouvez ignorer cet e-mail.
TEXT;
    }

    private function buildPasswordResetEmailHtml(string $resetUrl): string
    {
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Réinitialisation de votre mot de passe</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="background-color: #f8f9fa; padding: 30px; border-radius: 8px;">
        <h2 style="color: #2c3e50; margin-top: 0;">Réinitialisation de votre mot de passe</h2>
        <p>Bonjour,</p>
        <p>Vous avez demandé la réinitialisation de votre mot de passe. Cliquez sur le lien ci-dessous pour définir un nouveau mot de passe :</p>
        <p style="text-align: center; margin: 30px 0;">
            <a href="{$resetUrl}" style="background-color: #e74c3c; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; display: inline-block;">Réinitialiser mon mot de passe</a>
        </p>
        <p>Ou copiez ce lien dans votre navigateur :</p>
        <p style="word-break: break-all; color: #666; font-size: 14px;">{$resetUrl}</p>
        <p>Ce lien expirera dans 1 heure.</p>
        <hr style="border: none; border-top: 1px solid #eee; margin: 20px 0;">
        <p style="color: #999; font-size: 12px;">Si vous n'avez pas demandé cette réinitialisation, vous pouvez ignorer cet e-mail.</p>
    </div>
</body>
</html>
HTML;
    }

    private function buildPasswordResetEmailText(string $resetUrl): string
    {
        return <<<TEXT
Réinitialisation de votre mot de passe

Bonjour,

Vous avez demandé la réinitialisation de votre mot de passe. Cliquez sur le lien ci-dessous pour définir un nouveau mot de passe :

{$resetUrl}

Ce lien expirera dans 1 heure.

Si vous n'avez pas demandé cette réinitialisation, vous pouvez ignorer cet e-mail.
TEXT;
    }
}
