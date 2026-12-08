<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/** @property int $id @property int|null $service_id */
class RendezVousModel extends ActiveRecord
{
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'rendez_vous');
    }
}
