<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * @property int $id
 * @property int $user_id
 * @property string $token_hash
 * @property string $expires_at
 */
class PasswordResetTokenModel extends ActiveRecord
{
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'password_reset_tokens');
    }

    public function store(int $userId, string $tokenHash, string $expiresAt): void
    {
        (new self($this->databaseConnection))
            ->eq('user_id', $userId)
            ->deleteAll();

        $token = new self($this->databaseConnection);
        $token->user_id = $userId;
        $token->token_hash = $tokenHash;
        $token->expires_at = $expiresAt;
        $token->save();
    }

    public function findByHash(string $tokenHash): ?self
    {
        /** @var self $token */
        $token = (new self($this->databaseConnection))
            ->eq('token_hash', $tokenHash)
            ->find();

        return $token->isHydrated() ? $token : null;
    }

    public function deleteToken(int $id): void
    {
        (new self($this->databaseConnection))
            ->eq('id', $id)
            ->deleteAll();
    }
}
