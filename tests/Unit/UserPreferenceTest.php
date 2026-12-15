<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\UserPreferenceModel;
use App\Utils\Translator;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class UserPreferenceTest extends TestCase
{
    /** @var SimplePdo */
    private $db;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->exec('PRAGMA foreign_keys = ON');
        $this->db->exec("CREATE TABLE utilisateur (id INTEGER PRIMARY KEY AUTOINCREMENT, nom TEXT NOT NULL, prenom TEXT NOT NULL, email TEXT NOT NULL, mot_de_passe TEXT NOT NULL, role_id TEXT NOT NULL)");
        $this->db->exec("CREATE TABLE user_preferences (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL, preference_key VARCHAR(100) NOT NULL, preference_value TEXT, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (user_id) REFERENCES utilisateur(id) ON DELETE CASCADE, UNIQUE (user_id, preference_key))");
        $this->db->exec("INSERT INTO utilisateur (id, nom, prenom, email, mot_de_passe, role_id) VALUES (1, 'A', 'B', 'a@example.com', 'x', 'client')");
    }

    protected function tearDown(): void
    {
        unset($this->db);
    }

    public function testSetAndGetPreference(): void
    {
        $model = new UserPreferenceModel($this->db);
        $model->setValue(1, 'langue', 'en');
        $model->setValue(1, 'notifications', '0');

        self::assertSame('en', $model->getValue(1, 'langue'));
        self::assertSame('0', $model->getValue(1, 'notifications'));
        self::assertSame(['langue' => 'en', 'notifications' => '0'], $model->getAllForUser(1));

        // Update keeps a single row per (user, key).
        $model->setValue(1, 'langue', 'fr');
        self::assertSame('fr', $model->getValue(1, 'langue'));
        self::assertNull($model->getValue(1, 'inconnue'));
    }

    public function testTranslatorLoadsBothLanguagesWithoutDuplicatingKeys(): void
    {
        $langDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'lang';
        $fr = Translator::load('fr', $langDir);
        $en = Translator::load('en', $langDir);

        self::assertNotSame($fr['nav.dashboard'] ?? null, $en['nav.dashboard'] ?? null);
        self::assertSame(array_keys($fr), array_keys($en));
        self::assertSame('fr', Translator::normalize('xx'));
        self::assertSame('en', Translator::normalize('en'));
    }
}
