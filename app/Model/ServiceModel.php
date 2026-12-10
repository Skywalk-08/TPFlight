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
 */
class ServiceModel extends ActiveRecord
{
    // private $databaseConnection;

    public function __construct($databaseConnection)
    {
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
            ->eq('id', $id)
            ->find();

        return $service->isHydrated() ? $service : null;
    }
}
