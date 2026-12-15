<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * @property int $id
 * @property int $rendez_vous_id
 * @property string $date_heure
 * @property int $rendez_vous_statut_id
 * @property int|null $ancien_rendez_vous_statut_id
 * @property int|null $utilisateur_id
 * @property RendezVousStatutModel $status
 * @property RendezVousStatutModel|null $ancienStatus
 * @property UtilisateurModel|null $utilisateur
 */
class HistoriqueRendezVousModel extends ActiveRecord
{
    protected array $relations = [
        'status' => [self::BELONGS_TO, RendezVousStatutModel::class, 'rendez_vous_statut_id'],
        'ancienStatus' => [self::BELONGS_TO, RendezVousStatutModel::class, 'ancien_rendez_vous_statut_id'],
        'utilisateur' => [self::BELONGS_TO, UtilisateurModel::class, 'utilisateur_id'],
    ];

    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'historique_rendez_vous');
    }
}
