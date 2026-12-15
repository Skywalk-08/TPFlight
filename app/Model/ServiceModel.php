<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * Active Record for services, including their category label in list queries.
 *
 * @property int $id
 * @property string $libelle
 * @property float $prix
 * @property int $categorie_id
 * @property string $categorie_libelle
 * @property string|null $categorie_description
 * @property string|null $delete_at
 */
   class ServiceModel extends ActiveRecord
   {
       private $db;

       // protected $databaseConnection;

       public function __construct($databaseConnection)
    {
        $this->db = $databaseConnection;
        // $this->databaseConnection = $databaseConnection;
        parent::__construct($databaseConnection, 'service');
    }

    /** @return array<int, ActiveRecord> */
    public function categories(): array
    {
        return (new CategorieModel($this->databaseConnection))->orderByColumn('libelle')->findAll();
    }

    public function categoryExists(int $id): bool
    {
        return (new CategorieModel($this->databaseConnection))->find($id)->isHydrated();
    }

    public function hasAppointments(int $id): bool
    {
        return (new RendezVousDetailsModel($this->databaseConnection))
            ->eq('service_id', $id)
            ->count() > 0;
    }

    /** @return array<int, ActiveRecord> */
    public function findAllWithCategory(string $sort='categorie', string $direction='asc', ?int $categoryId = null, ?float $minPrice = null, ?float $maxPrice = null, string $search = ''): array
    {
        $columns = [
            'categorie' => 'categorie.libelle',
            'libelle' => 'service.libelle',
            'prix' => 'service.prix',
        ];
        $orderBy = $columns[$sort] ?? $columns['categorie'];
        $direction = strtolower($direction) === 'desc' ? 'DESC' : 'ASC';

        $query = $this
            ->select('service.id, service.libelle, service.prix, categorie.libelle AS categorie_libelle, categorie.description AS categorie_description')
            ->join('categorie', 'categorie.id = service.categorie_id', 'INNER')
            ->where('service.deleted_at IS NULL')
            ->order($orderBy . ' ' . $direction . ', service.id ASC');
        if ($categoryId !== null) {
            $query->eq('categorie_id', $categoryId);
        }
        if ($minPrice !== null) {
            $query->gte('prix', $minPrice);
        }
        if ($maxPrice !== null) {
            $query->lte('prix', $maxPrice);
        }
        if ($search !== '') {
            $query->startWrap()
                ->like('service.libelle', '%' . $search . '%', 'OR')
                ->like('categorie.libelle', '%' . $search . '%', 'OR')
                ->endWrap('AND');
        }
        return $query->findAll();
    }

    public function findByIdWithCategory(int $id): ?ActiveRecord
    {
        $service = $this
            ->select('service.id, service.libelle, service.prix, categorie.libelle AS categorie_libelle, categorie.description AS categorie_description')
            ->join('categorie', 'categorie.id = service.categorie_id', 'INNER')
            ->where('service.deleted_at IS NULL')
            ->eq('id', $id)
            ->find();

        return $service->isHydrated() ? $service : null;
    }

    /**
     * Soft delete a service (sets deleted_at)
     */
    public function softDelete(int $id): bool
    {
        $service = $this->find($id);
        if (!$service->isHydrated()) {
            return false;
        }
        $service->deleted_at = date('Y-m-d H:i:s');
        $service->save();
        return true;
    }

    /**
     * List soft-deleted services with their category.
     *
     * @return array<int, ActiveRecord>
     */
    public function findDeleted(string $sort = 'libelle', string $direction = 'asc', string $search = ''): array
    {
        $columns = [
            'libelle' => 'service.libelle',
            'prix' => 'service.prix',
            'categorie' => 'categorie.libelle',
        ];
        $orderBy = $columns[$sort] ?? $columns['libelle'];
        $direction = strtolower($direction) === 'desc' ? 'DESC' : 'ASC';

        $query = $this
            ->select('service.id, service.libelle, service.prix, service.deleted_at, categorie.libelle AS categorie_libelle, categorie.description AS categorie_description')
            ->join('categorie', 'categorie.id = service.categorie_id', 'INNER')
            ->where('service.deleted_at IS NOT NULL')
            ->order($orderBy . ' ' . $direction . ', service.id ASC');
        if ($search !== '') {
            $query->startWrap()
                ->like('service.libelle', '%' . $search . '%', 'OR')
                ->like('categorie.libelle', '%' . $search . '%', 'OR')
                ->endWrap('AND');
        }

        return $query->findAll();
    }

    /**
     * Restore a soft-deleted service (clears deleted_at).
     */
    public function restore(int $id, ?int $actorUserId = null): bool
    {
        $service = $this->find($id);
        if (!$service->isHydrated()) {
            return false;
        }
        if ($service->deleted_at === null) {
            return true;
        }
        $service->deleted_at = null;
        $service->save();

        if ($actorUserId !== null) {
            (new AuditLogModel($this->db))->recordDeletion($actorUserId, 'service_restored', $id, false);
        }

        return true;
    }

    /**
     * Suppression def d'un service reservé Amdin
     * supprime tout si aucun rendez vous n'y est associé
     */
    public function hardDelete(int $id, ?int $actorUserId = null): bool
    {
        if ($this->hasAppointments($id)) {
            return false;
        }
        $service = $this->find($id);
        if (!$service->isHydrated()) {
            return false;
        }
        if (!$service->delete()) {
            return false;
        }
        (new AuditLogModel($this->db))->recordDeletion($actorUserId, 'service', $id, true);
        return true;
    }
}
