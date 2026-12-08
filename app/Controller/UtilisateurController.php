<?php

namespace app\Controller;

use app\Model\Utilisateur;
use flight\Engine;

class UtilisateurController {

    protected Engine $app;

    public function __construct($app) {
		$this->app = $app;
	}

    public function getAll() {
        return Utilisateur::getAll($this->app->db);
    }

    public function getById($id) {
        $utilisateurModel = new Utilisateur($this->app->db);
        return $utilisateurModel->getById($id);
    }

    public function create(Utilisateur $utilisateur) {
        $utilisateurModel = new Utilisateur($this->app->db);
        return $utilisateurModel->create($utilisateur);
    }

    public function update(Utilisateur $utilisateur) {
        $utilisateurModel = new Utilisateur($this->app->db);
        return $utilisateurModel->update($utilisateur);
    }

    public function delete(Utilisateur $utilisateur) {
        $utilisateurModel = new Utilisateur($this->app->db);
        return $utilisateurModel->delete($utilisateur);
    }
}
?>
