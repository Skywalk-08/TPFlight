<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;

/**
 * @property int $id
 * @property int $rendez_vous_id
 * @property int $service_id
 * @property float $unit_price
 */
class RendezVousDetailsModel extends ActiveRecord
{
    private SimplePdo $db;

    protected array $relations = [
        'rendezVous' => [self::BELONGS_TO, RendezVousModel::class, 'rendez_vous_id'],
        'service' => [self::BELONGS_TO, ServiceModel::class, 'service_id'],
    ];

    public function __construct(SimplePdo $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'rendez_vous_details');
    }

    /** Recalculate the current total from the saved price snapshots. */
    public function calculateTotalForAppointment(int $appointmentId): string
    {
        $statement = $this->db->prepare(
            'SELECT COALESCE(SUM(unit_price), 0)
             FROM rendez_vous_details
             WHERE rendez_vous_id = :rendez_vous_id'
        );
        $statement->execute(['rendez_vous_id' => $appointmentId]);
        $total = $statement->fetchColumn();

        return $total === false ? '0.00' : (string) $total;
    }
}
