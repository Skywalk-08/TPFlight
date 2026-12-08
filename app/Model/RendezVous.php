<?php
namespace app\Model;

use Flight;
use PDO;

class RendezVous {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function getAll() {
        $stmt = $this->db->prepare("SELECT * FROM rendez_vous");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM rendez_vous WHERE id = :id LIMIT 1");
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();

        $rdv = $stmt->fetch(PDO::FETCH_ASSOC);

        return $rdv;
    }

    public function create($data) {
        $stmt = $this->db->prepare("INSERT INTO rendez_vous (date_heure, client_id, service_id, rendez_vous_statut_id) VALUES (:date_heure, :client_id, :service_id, :rendez_vous_statut_id)");
        $stmt->bindValue(':date_heure', $data['date_heure'], PDO::PARAM_STR);
        $stmt->bindValue(':client_id', (int) $data['client_id'], PDO::PARAM_INT);
        $stmt->bindValue(':service_id', isset($data['service_id']) ? (int) $data['service_id'] : null, PDO::PARAM_INT);
        $stmt->bindValue(':rendez_vous_statut_id', isset($data['rendez_vous_statut_id']) ? (int) $data['rendez_vous_statut_id'] : null, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM rendez_vous WHERE id = :id");
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function update($id, $data) {
        $stmt = $this->db->prepare("UPDATE rendez_vous SET date_heure = :date_heure, client_id = :client_id, service_id = :service_id, rendez_vous_statut_id = :rendez_vous_statut_id WHERE id = :id");
        $stmt->bindValue(':date_heure', $data['date_heure'], PDO::PARAM_STR);
        $stmt->bindValue(':client_id', (int) $data['client_id'], PDO::PARAM_INT);
        $stmt->bindValue(':service_id', isset($data['service_id']) ? (int) $data['service_id'] : null, PDO::PARAM_INT);
        $stmt->bindValue(':rendez_vous_statut_id', isset($data['rendez_vous_statut_id']) ? (int) $data['rendez_vous_statut_id'] : null, PDO::PARAM_INT);
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

}
