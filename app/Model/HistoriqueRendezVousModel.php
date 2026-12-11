<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * @property int $id
 * @property int $rendez_vous_id
 * @property string $date_heure
 * @property int $rendez_vous_statut_id
 */
class HistoriqueRendezVousModel extends ActiveRecord
{
    protected array $relations = [
        'status' => [self::BELONGS_TO, RendezVousStatutModel::class, 'rendez_vous_statut_id'],
    ];

    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'historique_rendez_vous');
    }
}
