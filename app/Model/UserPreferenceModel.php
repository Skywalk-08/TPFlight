<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * @property int    $id
 * @property int    $user_id
 * @property string $preference_key
 * @property string|null $preference_value
 * @property string $created_at
 * @property string $updated_at
 */
class UserPreferenceModel extends ActiveRecord
{
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'user_preferences');
    }

    public function getValue(int $userId, string $key): ?string
    {
        /** @var self $preference */
        $preference = (new self($this->databaseConnection))
            ->eq('user_id', $userId)
            ->eq('preference_key', $key)
            ->find();

        return $preference->isHydrated() ? (string) $preference->preference_value : null;
    }

    public function setValue(int $userId, string $key, ?string $value): void
    {
        /** @var self $preference */
        $preference = (new self($this->databaseConnection))
            ->eq('user_id', $userId)
            ->eq('preference_key', $key)
            ->find();

        if (!$preference->isHydrated()) {
            $preference->user_id = $userId;
            $preference->preference_key = $key;
        }
        $preference->preference_value = $value;
        $preference->save();
    }

    /**
     * @return array<string, string|null>
     */
    public function getAllForUser(int $userId): array
    {
        /** @var self[] $rows */
        $rows = (new self($this->databaseConnection))
            ->eq('user_id', $userId)
            ->findAll();

        $values = [];
        foreach ($rows as $row) {
            $values[(string) $row->preference_key] = $row->preference_value === null ? null : (string) $row->preference_value;
        }

        return $values;
    }
}
