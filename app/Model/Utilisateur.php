<?php
namespace app\Model;

use Flight;
use PDO;

class Utilisateur {
    private $db;

    public $id;
    public $nom;
    public $prenom;
    public $email;
    public $mot_de_passe;
    public $role_id;

    public function __construct($db) {
        $this->db = $db;
    }

    public static function getAll() {
        $stmt = $this->db->prepare("SELECT * FROM utilisateur");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM utilisateur WHERE id = :id LIMIT 1");
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user; // retourne null si aucun produit trouvé
    }

    public function create(Utilisateur $utilisateur) {
        $stmt = $this->db->prepare("INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role_id) VALUES (:nom, :prenom, :email, :mot_de_passe, :role_id)");
        $stmt->bindValue(':nom', $utilisateur->nom, PDO::PARAM_STR);
        $stmt->bindValue(':prenom', $utilisateur->prenom, PDO::PARAM_STR);
        $stmt->bindValue(':email', $utilisateur->email, PDO::PARAM_STR);
        $stmt->bindValue(':mot_de_passe', password_hash($utilisateur->mot_de_passe, PASSWORD_DEFAULT), PDO::PARAM_STR);
        $stmt->bindValue(':role_id', $utilisateur->role_id, PDO::PARAM_STR);
        return $stmt->execute();
    }

    public function delete(Utilisateur $utilisateur) {
        $stmt = $this->db->prepare("DELETE FROM utilisateur WHERE id = :id");
        $stmt->bindValue(':id', (int) $utilisateur->id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    
    public function update(Utilisateur $utilisateur) {
        $stmt = $this->db->prepare("UPDATE utilisateur SET nom = :nom, prenom = :prenom, email = :email, mot_de_passe = :mot_de_passe, role_id = :role_id WHERE id = :id");
        $stmt->bindValue(':nom', $utilisateur->nom, PDO::PARAM_STR);
        $stmt->bindValue(':prenom', $utilisateur->prenom, PDO::PARAM_STR);
        $stmt->bindValue(':email', $utilisateur->email, PDO::PARAM_STR);
        $stmt->bindValue(':mot_de_passe', password_hash($utilisateur->mot_de_passe, PASSWORD_DEFAULT), PDO::PARAM_STR);
        $stmt->bindValue(':role_id', $utilisateur->role_id, PDO::PARAM_STR);
        $stmt->bindValue(':id', (int) $utilisateur->id, PDO::PARAM_INT);
        return $stmt->execute();
    }

}
