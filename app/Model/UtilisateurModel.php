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
 * @property string|null $email_verified_at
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
        /** @var self $user */
        $user = $this
            ->where('deleted_at IS NULL')
            ->eq('email', $email)
            ->find();

        return $user->isHydrated() ? $user : null;
    }

    public function findActiveById(int $id): ?self
    {
        /** @var self $user */
        $user = (new self($this->databaseConnection))
            ->where('deleted_at IS NULL')
            ->eq('id', $id)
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

    public function emailExistsForAnotherUser(string $email, int $userId): bool
    {
        $user = (new self($this->databaseConnection))
            ->eq('email', $email)
            ->ne('id', $userId)
            ->find();

        return $user->isHydrated();
    }

    public function updateProfile(int $id, string $nom, string $prenom, string $email): bool
    {
        $user = $this->findActiveById($id);
        if ($user === null) {
            return false;
        }

        $user->nom = $nom;
        $user->prenom = $prenom;
        $user->email = $email;
        $user->save();

        return true;
    }

    public function updatePassword(int $id, string $passwordHash): bool
    {
        $user = $this->findActiveById($id);
        if ($user === null) {
            return false;
        }

        $user->mot_de_passe = $passwordHash;
        $user->save();

        return true;
    }
}
