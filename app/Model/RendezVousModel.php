<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * @property int $id
 * @property int $client_id
 * @property int|null $rendez_vous_statut_id
 * @property string $date_heure
 */
class RendezVousModel extends ActiveRecord
{
    protected array $relations = [
        'details' => [self::HAS_MANY, RendezVousDetailsModel::class, 'rendez_vous_id'],
    ];

    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'rendez_vous');
    }
}
