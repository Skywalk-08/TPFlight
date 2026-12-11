<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * @property string $email_hash
 * @property string $requested_at
 */
class PasswordResetRequestModel extends ActiveRecord
{
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'password_reset_requests');
    }

    public function wasRequestedRecently(string $emailHash, string $since): bool
    {
        /** @var self $request */
        $request = (new self($this->databaseConnection))
            ->eq('email_hash', $emailHash)
            ->find();

        return $request->isHydrated() && $request->requested_at >= $since;
    }

    public function record(string $emailHash, string $requestedAt): void
    {
        /** @var self $request */
        $request = (new self($this->databaseConnection))
            ->eq('email_hash', $emailHash)
            ->find();

        if (!$request->isHydrated()) {
            $request->email_hash = $emailHash;
        }
        $request->requested_at = $requestedAt;
        $request->save();
    }
}
