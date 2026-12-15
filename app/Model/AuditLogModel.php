<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use PDO;
use RuntimeException;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $action
 * @property string|null $entity_type
 * @property int|null $entity_id
 * @property string $created_at
 */
class AuditLogModel extends ActiveRecord
{
    private SimplePdo $db;

    public function __construct(SimplePdo $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'audit_logs');
    }

    public function recordLoginFailure(?int $userId): void
    {
        $entry = new self($this->db);
        $entry->user_id = $userId;
        $entry->action = 'login_failed';
        $entry->save();
    }

    public function recordDeletion(?int $userId, string $entityType, int $entityId, bool $permanent): void
    {
        $entry = new self($this->db);
        $entry->user_id = $userId;
        $entry->action = $entityType . ($permanent ? '_permanently_deleted' : '_soft_deleted');
        $entry->entity_type = $entityType;
        $entry->entity_id = $entityId;
        $entry->save();
    }

    /** @param array{action:string,user_id:int|null,date_from:string,date_to:string} $filters */
    public function countEntries(array $filters): int
    {
        [$where, $params] = $this->buildFilters($filters);
        $statement = $this->db->prepare('SELECT COUNT(*) FROM audit_logs' . $where);
        $statement->execute($params);

        return (int) $statement->fetchColumn();
    }

    /** @param array{action:string,user_id:int|null,date_from:string,date_to:string} $filters
     *  @return array<int, array<string, mixed>>
     */
    public function findEntries(array $filters, int $limit, int $offset): array
    {
        [$where, $params] = $this->buildFilters($filters);
        $statement = $this->db->prepare(
            'SELECT audit_logs.id, audit_logs.user_id, audit_logs.action, audit_logs.entity_type,
                    audit_logs.entity_id, audit_logs.created_at, utilisateur.nom, utilisateur.prenom
             FROM audit_logs
             LEFT JOIN utilisateur ON utilisateur.id = audit_logs.user_id' . $where . '
             ORDER BY audit_logs.created_at DESC, audit_logs.id DESC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $name => $value) {
            $statement->bindValue(':' . $name, $value);
        }
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<int, string> */
    public function findActions(): array
    {
        $statement = $this->db->query('SELECT DISTINCT action FROM audit_logs ORDER BY action');
        if ($statement === false) {
            throw new RuntimeException('Unable to read audit log actions.');
        }
        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }

    /** @return array<int, array{id:int,nom:string,prenom:string}> */
    public function findUsers(): array
    {
        $statement = $this->db->query(
            'SELECT DISTINCT utilisateur.id, utilisateur.nom, utilisateur.prenom
             FROM audit_logs INNER JOIN utilisateur ON utilisateur.id = audit_logs.user_id
             ORDER BY utilisateur.nom, utilisateur.prenom'
        );
        if ($statement === false) {
            throw new RuntimeException('Unable to read audit log users.');
        }
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @param array{action:string,user_id:int|null,date_from:string,date_to:string} $filters
     *  @return array{string,array<string,mixed>}
     */
    private function buildFilters(array $filters): array
    {
        $conditions = [];
        $params = [];
        if ($filters['action'] !== '') {
            $conditions[] = 'action = :action';
            $params['action'] = $filters['action'];
        }
        if ($filters['user_id'] !== null) {
            $conditions[] = 'user_id = :user_id';
            $params['user_id'] = $filters['user_id'];
        }
        if ($filters['date_from'] !== '') {
            $conditions[] = 'created_at >= :date_from';
            $params['date_from'] = $filters['date_from'] . ' 00:00:00';
        }
        if ($filters['date_to'] !== '') {
            $conditions[] = 'created_at <= :date_to';
            $params['date_to'] = $filters['date_to'] . ' 23:59:59';
        }

        return [$conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions), $params];
    }
}
