<?php 
declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use RuntimeException;

/**
 * Active Record for client accounts stored in utilisateur.
 *
 * @property int $id
 * @property string $nom
 * @property string $prenom
 * @property string $email
 * @property string|null $email_verified_at
 * @property string|null $email_verification_token_hash
 * @property string|null $email_verification_expires_at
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
        if ((string) $user->email !== $email) {
            $user->email_verified_at = null;
            $user->email_verification_token_hash = null;
            $user->email_verification_expires_at = null;
        }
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

    public function verifyEmailToken(string $tokenHash, string $verifiedAt): bool
    {
        $statement = $this->databaseConnection->prepare(
            'UPDATE utilisateur
             SET email_verified_at = :verified_at,
                 email_verification_token_hash = NULL,
                 email_verification_expires_at = NULL
             WHERE email_verification_token_hash = :token_hash
               AND email_verification_expires_at > :verified_at
               AND email_verified_at IS NULL
               AND deleted_at IS NULL',
        );
        if ($statement === false) {
            throw new RuntimeException('Unable to prepare the email verification query.');
        }

        if (!$statement->execute([
            'verified_at' => $verifiedAt,
            'token_hash' => $tokenHash,
        ])) {
            throw new RuntimeException('Unable to execute the email verification query.');
        }

        return $statement->rowCount() === 1;
    }

    public function verifyPendingEmailToken(string $tokenHash, string $verifiedAt): bool
    {
        $statement = $this->databaseConnection->prepare(
            'UPDATE utilisateur
             SET email = pending_email,
                 email_verified_at = :verified_at,
                 pending_email = NULL,
                 pending_email_verification_token_hash = NULL,
                 pending_email_verification_expires_at = NULL
             WHERE pending_email_verification_token_hash = :token_hash
               AND pending_email_verification_expires_at > :verified_at
               AND pending_email IS NOT NULL
               AND deleted_at IS NULL',
        );
        if ($statement === false) {
            throw new RuntimeException('Unable to prepare the pending email verification query.');
        }

        if (!$statement->execute([
            'verified_at' => $verifiedAt,
            'token_hash' => $tokenHash,
        ])) {
            throw new RuntimeException('Unable to execute the pending email verification query.');
        }

        return $statement->rowCount() === 1;
    }

    public function issueEmailVerificationToken(
        string $email,
        string $tokenHash,
        string $expiresAt,
        string $resendAllowedAfter
    ): bool {
        $statement = $this->databaseConnection->prepare(
            'UPDATE utilisateur
             SET email_verification_token_hash = :token_hash,
                 email_verification_expires_at = :expires_at
             WHERE email = :email
               AND email_verified_at IS NULL
               AND deleted_at IS NULL
               AND (
                   email_verification_expires_at IS NULL
                   OR email_verification_expires_at <= :resend_allowed_after
               )'
        );
        if ($statement === false) {
            throw new RuntimeException('Unable to prepare the email verification resend query.');
        }

        if (!$statement->execute([
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
            'email' => $email,
            'resend_allowed_after' => $resendAllowedAfter,
        ])) {
            throw new RuntimeException('Unable to execute the email verification resend query.');
        }

        return $statement->rowCount() === 1;
    }
}
