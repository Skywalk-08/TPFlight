<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;

class ClientModel
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function countClients(): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM utilisateur WHERE role_id = :role');
        $stmt->execute(['role' => 'client']);

        return (int) $stmt->fetchColumn();
    }

    /** @return array<int, array<string, mixed>> */
    public function getClients(int $limit, int $offset, string $sort, string $direction): array
    {
        $columns = [
            'nom' => 'u.nom',
            'prenom' => 'u.prenom',
            'email' => 'u.email',
            'genre' => 'f.genre',
            'date_naissance' => 'f.date_naissance',
            'description' => 'f.description',
        ];
        $orderBy = $columns[$sort] ?? $columns['nom'];
        $direction = strtolower($direction) === 'desc' ? 'DESC' : 'ASC';
        $stmt = $this->db->prepare(
            'SELECT u.id, u.nom, u.prenom, u.email, f.genre, f.date_naissance, f.description
             FROM utilisateur u
             INNER JOIN fiche_client f ON f.client_id = u.id
             WHERE u.role_id = :role
             ORDER BY ' . $orderBy . ' ' . $direction . ', u.id ASC
             LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue(':role', 'client', PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<string, mixed>|null */
    public function getClientById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT u.id, u.nom, u.prenom, u.email, f.genre, f.date_naissance, f.description
             FROM utilisateur u
             INNER JOIN fiche_client f ON f.client_id = u.id
             WHERE u.id = :id AND u.role_id = :role
             LIMIT 1'
        );
        $stmt->execute([
            'id' => $id,
            'role' => 'client',
        ]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);

        return $client === false ? null : $client;
    }

    public function emailExists(string $email, int $exceptId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT id FROM utilisateur WHERE email = :email AND id != :id LIMIT 1'
        );
        $stmt->execute([
            'email' => $email,
            'id' => $exceptId,
        ]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * @param array{
     *     nom: string,
     *     prenom: string,
     *     email: string,
     *     genre: string,
     *     date_naissance: string,
     *     description: string
     * } $data
     */
    public function updateClient(int $id, array $data): void
    {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                'UPDATE utilisateur SET nom = :nom, prenom = :prenom, email = :email
                 WHERE id = :id AND role_id = :role'
            );
            $stmt->execute([
                'nom' => $data['nom'],
                'prenom' => $data['prenom'],
                'email' => $data['email'],
                'id' => $id,
                'role' => 'client',
            ]);

            $stmt = $this->db->prepare(
                'UPDATE fiche_client
                 SET genre = :genre, date_naissance = :date_naissance, description = :description
                 WHERE client_id = :id'
            );
            $stmt->execute([
                'genre' => $data['genre'],
                'date_naissance' => $data['date_naissance'],
                'description' => $data['description'],
                'id' => $id,
            ]);

            $this->db->commit();
        } catch (\Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    public function deleteClient(int $id): bool
    {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM rendez_vous WHERE client_id = :id');
            $stmt->execute(['id' => $id]);

            if ((int) $stmt->fetchColumn() > 0) {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare('DELETE FROM fiche_client WHERE client_id = :id');
            $stmt->execute(['id' => $id]);

            $stmt = $this->db->prepare(
                'DELETE FROM utilisateur WHERE id = :id AND role_id = :role'
            );
            $stmt->execute([
                'id' => $id,
                'role' => 'client',
            ]);

            if ($stmt->rowCount() === 0) {
                $this->db->rollBack();
                return false;
            }

            $this->db->commit();
            return true;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }
}
