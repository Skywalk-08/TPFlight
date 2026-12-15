<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * @property int $id
 * @property string $libelle
 */
class RendezVousStatutModel extends ActiveRecord
{
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'rendez_vous_statut');
    }

    /**
     * Règles de transition de statut autorisées côté serveur.
     *
     * @return array<string, array{from: string, to: list<string>, roles: list<string>}>
     */
    public static function transitionRules(): array
    {
        return [
            'Planifié_Confirmé' => ['from' => 'Planifié', 'to' => ['Confirmé'], 'roles' => ['admin', 'praticien', 'secretaire']],
            'Planifié_Annulé' => ['from' => 'Planifié', 'to' => ['Annulé'], 'roles' => ['admin', 'praticien', 'secretaire', 'client']],
            'Confirmé_Terminé' => ['from' => 'Confirmé', 'to' => ['Terminé'], 'roles' => ['admin', 'praticien', 'secretaire']],
            'Confirmé_Annulé' => ['from' => 'Confirmé', 'to' => ['Annulé'], 'roles' => ['admin', 'praticien', 'secretaire']],
            'Confirmé_Absent' => ['from' => 'Confirmé', 'to' => ['Absent'], 'roles' => ['admin', 'praticien', 'secretaire']],
        ];
    }

    /**
     * Statuts cibles autorisés depuis un statut de départ pour un rôle donné.
     *
     * @return list<string>
     */
    public function allowedNext(string $currentLabel, string $role): array
    {
        $targets = [];
        foreach (self::transitionRules() as $rule) {
            if ($rule['from'] === $currentLabel && in_array($role, $rule['roles'], true)) {
                $targets = array_merge($targets, $rule['to']);
            }
        }

        return array_values(array_unique($targets));
    }

    /**
     * Vérifie qu'une transition est autorisée pour le rôle donné.
     */
    public function isTransitionAllowed(string $currentLabel, string $targetLabel, string $role): bool
    {
        return in_array($targetLabel, $this->allowedNext($currentLabel, $role), true);
    }
}
