<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\UtilisateurModel;
use App\Model\FicheClientModel;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class AuthController
{
    private $app;
    private $db;
    private $utilisateurModel;
    private $ficheClientModel;
    private $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->utilisateurModel = new UtilisateurModel($db);
        $this->ficheClientModel = new FicheClientModel($db);
        $this->session = $session;
    }

    public function login(): void
    {
        if ($this->app->request()->method === 'POST') {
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
                $this->app->render('auth/login', ['errors' => $errors, 'values' => ['email' => $email]]);
                return;
            }

            $utilisateur = (new UtilisateurModel($this->db))
                ->eq('email', $email)
                ->find();

            if (!$utilisateur->isHydrated() || !password_verify($mot_de_passe, $utilisateur->mot_de_passe)) {
                $this->app->render('auth/login', [
                    'errors' => ['mot_de_passe' => 'Adresse e-mail ou mot de passe incorrect.'],
                    'values' => ['email' => $email],
                ]);
                return;
            }

            $this->session->set('user_id', $utilisateur->id);
            $this->session->set('user_role', $utilisateur->role_id);

            $dashboardByRole = [
                'admin' => '/admin/dashboard',
                'secretaire' => '/secretaire/dashboard',
                'praticien' => '/praticien/dashboard',
                'client' => '/clients/dashboard',
            ];
            $this->app->redirect($dashboardByRole[$utilisateur->role_id] ?? '/auth/login');
        } else {
            $this->app->render('auth/login', ['errors' => [], 'values' => ['email' => '']]);
        }
    }

    public function logout(): void
    {
        $this->session->clear();
        $this->app->redirect('/auth/login');
    }

    public function inscription(): void
    {
        if ($this->app->request()->method === 'POST') {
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
                $this->app->render('auth/inscription', ['errors' => $errors, 'values' => $values]);
                return;
            }

            if ((new UtilisateurModel($this->db))->eq('email', $email)->find()->isHydrated()) {
                $this->app->render('auth/inscription', [
                    'errors' => ['email' => 'Cette adresse e-mail est déjà utilisée.'],
                    'values' => $values,
                ]);
                return;
            }

            try {
                $utilisateur = new UtilisateurModel($this->db);
                $utilisateur->nom = $nom;
                $utilisateur->prenom = $prenom;
                $utilisateur->email = $email;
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
                ]);
                return;
            }

            $this->session->set('user_id', $utilisateur->id);
            $this->session->set('user_role', 'client');

            $this->app->redirect('/clients/dashboard');
        } else {
            $this->app->render('auth/inscription', [
                'errors' => [],
                'values' => ['nom' => '', 'prenom' => '', 'email' => '', 'genre' => '', 'date_naissance' => '', 'description' => ''],
            ]);
        }
    }

    public function inscriptionForm(): void
    {
        $this->app->render('auth/inscription', [
            'errors' => [],
            'values' => ['nom' => '', 'prenom' => '', 'email' => '', 'genre' => '', 'date_naissance' => '', 'description' => ''],
        ]);
    }
}
