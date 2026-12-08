<?php
namespace app\Model;

use Flight;
use PDO;

class Role {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function getAll() {
        $stmt = $this->db->prepare("SELECT * FROM role");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM role WHERE id = :id LIMIT 1");
        $stmt->bindValue(':id', $id, PDO::PARAM_STR);
        $stmt->execute();

        $role = $stmt->fetch(PDO::FETCH_ASSOC);

        return $role;
    }

    public function create($data) {
        $stmt = $this->db->prepare("INSERT INTO role (id, libelle) VALUES (:id, :libelle)");
        $stmt->bindValue(':id', $data['id'], PDO::PARAM_STR);
        $stmt->bindValue(':libelle', $data['libelle'], PDO::PARAM_STR);
        return $stmt->execute();
    }

    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM role WHERE id = :id");
        $stmt->bindValue(':id', $id, PDO::PARAM_STR);
        return $stmt->execute();
    }

    public function update($id, $data) {
        $stmt = $this->db->prepare("UPDATE role SET libelle = :libelle WHERE id = :id");
        $stmt->bindValue(':libelle', $data['libelle'], PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_STR);
        return $stmt->execute();
    }

}
