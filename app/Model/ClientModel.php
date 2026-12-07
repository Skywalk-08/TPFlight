<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * Active Record for client accounts stored in utilisateur.
 *
 * @property int $id
 * @property string $nom
 * @property string $prenom
 * @property string $email
 * @property string $mot_de_passe
 * @property string $role_id
 * @property FicheClientModel|null $fiche
 */
class ClientModel extends ActiveRecord
{
    protected array $relations = [
        'fiche' => [self::HAS_ONE, FicheClientModel::class, 'client_id'],
    ];

    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'utilisateur');
    }
}
