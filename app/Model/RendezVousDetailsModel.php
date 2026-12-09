<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * @property int $id
 * @property int $rendez_vous_id
 * @property int $service_id
 * @property float $unit_price
 */
class RendezVousDetailsModel extends ActiveRecord
{
    protected array $relations = [
        'rendezVous' => [self::BELONGS_TO, RendezVousModel::class, 'rendez_vous_id'],
        'service' => [self::BELONGS_TO, ServiceModel::class, 'service_id'],
    ];

    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'rendez_vous_details');
    }
}
