<?php
namespace app\Model;

use Flight;
use PDO;

class FicheClient {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function getAll() {
        $stmt = $this->db->prepare("SELECT * FROM fiche_client");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM fiche_client WHERE id = :id LIMIT 1");
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();

        $fiche = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fiche;
    }

    public function create($data) {
        $stmt = $this->db->prepare("INSERT INTO fiche_client (genre, client_id, role_id, date_naissance, description) VALUES (:genre, :client_id, :role_id, :date_naissance, :description)");
        $stmt->bindValue(':genre', $data['genre'], PDO::PARAM_STR);
        $stmt->bindValue(':client_id', (int) $data['client_id'], PDO::PARAM_INT);
        $stmt->bindValue(':role_id', $data['role_id'] ?? 'client', PDO::PARAM_STR);
        $stmt->bindValue(':date_naissance', $data['date_naissance'], PDO::PARAM_STR);
        $stmt->bindValue(':description', $data['description'] ?? null, PDO::PARAM_STR);
        return $stmt->execute();
    }

    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM fiche_client WHERE id = :id");
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function update($id, $data) {
        $stmt = $this->db->prepare("UPDATE fiche_client SET genre = :genre, client_id = :client_id, role_id = :role_id, date_naissance = :date_naissance, description = :description WHERE id = :id");
        $stmt->bindValue(':genre', $data['genre'], PDO::PARAM_STR);
        $stmt->bindValue(':client_id', (int) $data['client_id'], PDO::PARAM_INT);
        $stmt->bindValue(':role_id', $data['role_id'] ?? 'client', PDO::PARAM_STR);
        $stmt->bindValue(':date_naissance', $data['date_naissance'], PDO::PARAM_STR);
        $stmt->bindValue(':description', $data['description'] ?? null, PDO::PARAM_STR);
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

}
