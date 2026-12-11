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
 * @property string|null $deleted_at
 **/
class UtilisateurModel extends ActiveRecord
{
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'utilisateur');
    }

    /**
     * Find user by email, excluding soft-deleted accounts
     */
    public function findActiveByEmail(string $email): ?self
    {
        $user = $this
            ->where('deleted_at IS NULL')
            ->eq('email', $email)
            ->find();

        return $user->isHydrated() ? $user : null;
    }
    
    /**
     * Check if email exists (including soft-deleted for uniqueness)
     */
    public function emailExists(string $email): bool
    {
        $user = $this->eq('email', $email)->find();
        return $user->isHydrated();
    }
}