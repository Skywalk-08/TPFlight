<?php
namespace app\Model;

use Flight;
use PDO;

class HistoriqueRendezVous {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function getAll() {
        $stmt = $this->db->prepare("SELECT * FROM historique_rendez_vous");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM historique_rendez_vous WHERE id = :id LIMIT 1");
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();

        $hist = $stmt->fetch(PDO::FETCH_ASSOC);

        return $hist;
    }

    public function create($data) {
        $stmt = $this->db->prepare("INSERT INTO historique_rendez_vous (rendez_vous_id, date_heure, rendez_vous_statut_id) VALUES (:rendez_vous_id, :date_heure, :rendez_vous_statut_id)");
        $stmt->bindValue(':rendez_vous_id', isset($data['rendez_vous_id']) ? (int) $data['rendez_vous_id'] : null, PDO::PARAM_INT);
        $stmt->bindValue(':date_heure', $data['date_heure'], PDO::PARAM_STR);
        $stmt->bindValue(':rendez_vous_statut_id', isset($data['rendez_vous_statut_id']) ? (int) $data['rendez_vous_statut_id'] : null, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM historique_rendez_vous WHERE id = :id");
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function update($id, $data) {
        $stmt = $this->db->prepare("UPDATE historique_rendez_vous SET rendez_vous_id = :rendez_vous_id, date_heure = :date_heure, rendez_vous_statut_id = :rendez_vous_statut_id WHERE id = :id");
        $stmt->bindValue(':rendez_vous_id', isset($data['rendez_vous_id']) ? (int) $data['rendez_vous_id'] : null, PDO::PARAM_INT);
        $stmt->bindValue(':date_heure', $data['date_heure'], PDO::PARAM_STR);
        $stmt->bindValue(':rendez_vous_statut_id', isset($data['rendez_vous_statut_id']) ? (int) $data['rendez_vous_statut_id'] : null, PDO::PARAM_INT);
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

}
