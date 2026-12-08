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

            if (empty($email) || empty($mot_de_passe)) {
                $this->session->set('auth_error', 'Veuillez remplir tous les champs.');
                $this->app->redirect('/auth/login');
                return;
            }

            $utilisateur = (new UtilisateurModel($this->db))
                ->eq('email', $email)
                ->find();

            if (!$utilisateur->isHydrated() || !password_verify($mot_de_passe, $utilisateur->mot_de_passe)) {
                $this->session->set('auth_error', 'Email ou mot de passe incorrect.');
                $this->app->redirect('/auth/login');
                return;
            }

            $this->session->set('user_id', $utilisateur->id);
            $this->session->set('user_role', $utilisateur->role_id);

            if ($utilisateur->role_id === 'admin') {
                $this->app->redirect('/admin');
            } if( $utilisateur->role_id === 'dentiste') {
                $this->app->redirect('/dentiste');
            } else if ($utilisateur->role_id === 'secretaire') {
                $this->app->redirect('/secretaire');
            } else {
                $this->app->redirect('/clients');
            }
        } else {
            $error = $this->session->get('auth_error');
            $this->session->delete('auth_error');
            $this->app->render('auth/login', ['error' => $error]);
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

            if (empty($nom) || empty($prenom) || empty($email) || empty($mot_de_passe) || empty($genre) || empty($date_naissance) || empty($description)) {
                $this->session->set('auth_error', 'Veuillez remplir tous les champs.');
                $this->app->redirect('/auth/inscription');
                return;
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->session->set('auth_error', 'Adresse email invalide.');
                $this->app->redirect('/auth/inscription');
                return;
            }

            if ((new UtilisateurModel($this->db))->eq('email', $email)->find()->isHydrated()) {
                $this->session->set('auth_error', 'Cette adresse email est déjà utilisée.');
                $this->app->redirect('/auth/inscription');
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
                $this->session->set('auth_error', 'La création du compte a échoué. Veuillez réessayer.');
                $this->app->redirect('/auth/inscription');
                return;
            }

            $this->session->set('user_id', $utilisateur->id);
            $this->session->set('user_role', 'client');

            $this->app->redirect('/clients');
        } else {
            $error = $this->session->get('auth_error');
            $this->session->delete('auth_error');
            $this->app->render('auth/inscription', ['error' => $error]);
        }
    }

    public function inscriptionForm(): void
    {
        $this->app->render('auth/inscription');
    }
}
