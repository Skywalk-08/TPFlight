<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;
use App\Model\AuditLogModel;

class ClientModel
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function countClients(?string $genre = null, ?int $minAge = null, ?int $maxAge = null, string $search = ''): int
    {
        $age = "(CAST(strftime('%Y', 'now') AS INTEGER) - CAST(strftime('%Y', f.date_naissance) AS INTEGER) - (strftime('%m-%d', 'now') < strftime('%m-%d', f.date_naissance)))";
        $sql = 'SELECT COUNT(*) FROM utilisateur u INNER JOIN fiche_client f ON f.client_id = u.id WHERE u.role_id = :role AND u.deleted_at IS NULL';
        $params = ['role' => 'client'];
        if ($genre !== null) {
            $sql .= ' AND f.genre = :genre';
            $params['genre'] = $genre;
        }
        if ($minAge !== null) {
            $sql .= ' AND ' . $age . ' >= :min_age';
            $params['min_age'] = $minAge;
        }
        if ($maxAge !== null) {
            $sql .= ' AND ' . $age . ' <= :max_age';
            $params['max_age'] = $maxAge;
        }
        if ($search !== '') {
            $sql .= ' AND (u.nom LIKE :search OR u.prenom LIKE :search OR u.email LIKE :search OR f.description LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /** @return array<int, array<string, mixed>> */
    public function getClients(
        int $limit,
        int $offset,
        string $sort,
        string $direction,
        ?string $genre = null,
        ?int $minAge = null,
        ?int $maxAge = null,
        string $search = ''
    ): array
    {
        $age = "(CAST(strftime('%Y', 'now') AS INTEGER) - CAST(strftime('%Y', f.date_naissance) AS INTEGER) - (strftime('%m-%d', 'now') < strftime('%m-%d', f.date_naissance)))";
        $columns = [
            'nom' => 'u.nom',
            'prenom' => 'u.prenom',
            'email' => 'u.email',
            'genre' => 'f.genre',
            'age' => 'age',
            'description' => 'f.description',
        ];
        $orderBy = $columns[$sort] ?? $columns['nom'];
        $direction = strtolower($direction) === 'desc' ? 'DESC' : 'ASC';
        $sql = 'SELECT u.id, u.nom, u.prenom, u.email, u.email_verified_at, f.genre, f.date_naissance, ' . $age . ' AS age, f.description
             FROM utilisateur u
             INNER JOIN fiche_client f ON f.client_id = u.id
             WHERE u.role_id = :role AND u.deleted_at IS NULL';
        $params = ['role' => 'client'];
        if ($genre !== null) {
            $sql .= ' AND f.genre = :genre';
            $params['genre'] = $genre;
        }
        if ($minAge !== null) {
            $sql .= ' AND ' . $age . ' >= :min_age';
            $params['min_age'] = $minAge;
        }
        if ($maxAge !== null) {
            $sql .= ' AND ' . $age . ' <= :max_age';
            $params['max_age'] = $maxAge;
        }
        if ($search !== '') {
            $sql .= ' AND (u.nom LIKE :search OR u.prenom LIKE :search OR u.email LIKE :search OR f.description LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }
        $sql .= ' ORDER BY ' . $orderBy . ' ' . $direction . ', u.id ASC LIMIT :limit OFFSET :offset';
        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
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
             WHERE u.id = :id AND u.role_id = :role AND u.deleted_at IS NULL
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
            'SELECT id FROM utilisateur WHERE email = :email AND id != :id AND deleted_at IS NULL LIMIT 1'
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

            $stmt = $this->db->prepare(
                'UPDATE utilisateur SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id AND role_id = :role'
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

    /**
     * Suppression definitive seul admin peut faire
     * supprimer utilisateur client et sa fiche client
     */
    public function hardDeleteClient(int $id, ?int $actorUserId = null): bool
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
            (new AuditLogModel($this->db))->recordDeletion($actorUserId, 'client', $id, true);
            return true;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * List soft-deleted clients (utilisateur with role_id='client' and deleted_at set).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getDeletedClients(
        int $limit,
        int $offset,
        string $sort,
        string $direction,
        string $search = ''
    ): array {
        $age = "(CAST(strftime('%Y', 'now') AS INTEGER) - CAST(strftime('%Y', f.date_naissance) AS INTEGER) - (strftime('%m-%d', 'now') < strftime('%m-%d', f.date_naissance)))";
        $columns = [
            'nom' => 'u.nom',
            'prenom' => 'u.prenom',
            'email' => 'u.email',
            'genre' => 'f.genre',
            'age' => 'age',
            'description' => 'f.description',
        ];
        $orderBy = $columns[$sort] ?? $columns['nom'];
        $direction = strtolower($direction) === 'desc' ? 'DESC' : 'ASC';
        $sql = 'SELECT u.id, u.nom, u.prenom, u.email, u.deleted_at, f.genre, f.date_naissance, ' . $age . ' AS age, f.description
             FROM utilisateur u
             INNER JOIN fiche_client f ON f.client_id = u.id
             WHERE u.role_id = :role AND u.deleted_at IS NOT NULL';
        $params = ['role' => 'client'];
        if ($search !== '') {
            $sql .= ' AND (u.nom LIKE :search OR u.prenom LIKE :search OR u.email LIKE :search OR f.description LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }
        $sql .= ' ORDER BY ' . $orderBy . ' ' . $direction . ', u.id ASC LIMIT :limit OFFSET :offset';
        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** @return int */
    public function countDeletedClients(string $search = ''): int
    {
        $sql = 'SELECT COUNT(*) FROM utilisateur u INNER JOIN fiche_client f ON f.client_id = u.id WHERE u.role_id = :role AND u.deleted_at IS NOT NULL';
        $params = ['role' => 'client'];
        if ($search !== '') {
            $sql .= ' AND (u.nom LIKE :search OR u.prenom LIKE :search OR u.email LIKE :search OR f.description LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }
        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * Restore a soft-deleted client (clears deleted_at).
     */
    public function restoreClient(int $id, ?int $actorUserId = null): bool
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'UPDATE utilisateur SET deleted_at = NULL WHERE id = :id AND role_id = :role AND deleted_at IS NOT NULL'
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

            if ($actorUserId !== null) {
                (new AuditLogModel($this->db))->recordDeletion($actorUserId, 'client_restored', $id, false);
            }

            return true;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }
}
