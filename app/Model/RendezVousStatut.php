<?php
namespace app\Model;

use Flight;
use PDO;

class RendezVousStatut {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function getAll() {
        $stmt = $this->db->prepare("SELECT * FROM rendez_vous_statut");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM rendez_vous_statut WHERE id = :id LIMIT 1");
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();

        $statut = $stmt->fetch(PDO::FETCH_ASSOC);

        return $statut;
    }

    public function create($data) {
        $stmt = $this->db->prepare("INSERT INTO rendez_vous_statut (libelle) VALUES (:libelle)");
        $stmt->bindValue(':libelle', $data['libelle'], PDO::PARAM_STR);
        return $stmt->execute();
    }

    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM rendez_vous_statut WHERE id = :id");
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function update($id, $data) {
        $stmt = $this->db->prepare("UPDATE rendez_vous_statut SET libelle = :libelle WHERE id = :id");
        $stmt->bindValue(':libelle', $data['libelle'], PDO::PARAM_STR);
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

}
