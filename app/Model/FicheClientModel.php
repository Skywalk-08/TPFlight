<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * Active Record for client details stored in fiche_client.
 *
 * @property int $id
 * @property string $genre
 * @property int $client_id
 * @property string $role_id
 * @property string $date_naissance
 * @property string|null $description
 */
class FicheClientModel extends ActiveRecord
{
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'fiche_client');
    }
}
