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

    public function __construct($databaseConnection)
    {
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

    /** @return array<int, ActiveRecord> */
    public function findAllWithCategory(): array
    {
        return $this
            ->select('service.id, service.libelle, service.prix, categorie.libelle AS categorie_libelle, categorie.description AS categorie_description')
            ->join('categorie', 'categorie.id = service.categorie_id', 'INNER')
            ->order('categorie.libelle ASC, service.libelle ASC')
            ->findAll();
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
