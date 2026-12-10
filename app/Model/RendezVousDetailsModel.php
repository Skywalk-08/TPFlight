<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * @property int $id
 * @property int $rendez_vous_id
 * @property int $service_id
 * @property float $unit_price
 * @property ServiceModel $service
 * @property RendezVousModel $rendezVous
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

    public function calculateTotalForAppointment(int $appointmentId): string
    {
        if ($this->databaseConnection === null) {
            return '0.00';
        }

        $statement = $this->databaseConnection->prepare(
            'SELECT COALESCE(SUM(unit_price), 0)
             FROM rendez_vous_details
             WHERE rendez_vous_id = :rendez_vous_id'
        );
        $statement->execute(['rendez_vous_id' => $appointmentId]);
        $total = $statement->fetchColumn();

        return $total === false ? '0.00' : (string) $total;
    }
}
