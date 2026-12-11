<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ProfileController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ProfileControllerTest extends TestCase
{
    public function testProfileUpdateIgnoresSubmittedRole(): void
    {
        $db = $this->createDatabase();
        $session = new Session(['test_mode' => true]);
        $session->set('user_id', 1);
        $session->set('user_role', 'client');
        $session->set('csrf_token', 'valid-token');

        $request = new Request();
        $request->data->setData([
            'nom' => 'Nouveau nom',
            'prenom' => 'Nouveau prénom',
            'email' => 'nouveau@example.test',
            'role' => 'admin',
            'csrf_token' => 'valid-token',
        ]);
        $app = $this->createEngineMock($request);
        $app->expects($this->once())->method('redirect')->with('/profile');

        (new ProfileController($app, $db, $session))->update();

        $statement = $db->query('SELECT nom, prenom, email, role_id FROM utilisateur WHERE id = 1');
        $this->assertNotFalse($statement);
        $user = $statement->fetch(\PDO::FETCH_ASSOC);
        $this->assertSame('Nouveau nom', $user['nom']);
        $this->assertSame('Nouveau prénom', $user['prenom']);
        $this->assertSame('nouveau@example.test', $user['email']);
        $this->assertSame('client', $user['role_id']);
    }

    public function testPasswordChangeRequiresTheCurrentPassword(): void
    {
        $db = $this->createDatabase();
        $session = new Session(['test_mode' => true]);
        $session->set('user_id', 1);
        $session->set('user_role', 'client');
        $session->set('csrf_token', 'valid-token');

        $request = new Request();
        $request->data->setData([
            'ancien_mot_de_passe' => 'incorrect-password',
            'nouveau_mot_de_passe' => 'new-password-123',
            'confirmation_mot_de_passe' => 'new-password-123',
            'csrf_token' => 'valid-token',
        ]);
        $app = $this->createEngineMock($request);
        $renderedData = [];
        $renderedTemplate = '';
        $app->expects($this->once())
            ->method('render')
            ->willReturnCallback(static function (string $template, array $data = []) use (&$renderedTemplate, &$renderedData): void {
                $renderedTemplate = $template;
                $renderedData = $data;
            });
        $app->expects($this->never())->method('redirect');

        (new ProfileController($app, $db, $session))->updatePassword();

        $this->assertSame('profile/index', $renderedTemplate);
        $this->assertArrayHasKey('ancien_mot_de_passe', $renderedData['passwordErrors'] ?? []);
        $statement = $db->query('SELECT mot_de_passe FROM utilisateur WHERE id = 1');
        $this->assertNotFalse($statement);
        $storedHash = (string) $statement->fetchColumn();
        $this->assertTrue(password_verify('old-password-123', $storedHash));
    }

    public function testPasswordChangesWhenTheCurrentPasswordIsCorrect(): void
    {
        $db = $this->createDatabase();
        $session = new Session(['test_mode' => true]);
        $session->set('user_id', 1);
        $session->set('user_role', 'client');
        $session->set('csrf_token', 'valid-token');

        $request = new Request();
        $request->data->setData([
            'ancien_mot_de_passe' => 'old-password-123',
            'nouveau_mot_de_passe' => 'new-password-123',
            'confirmation_mot_de_passe' => 'new-password-123',
            'csrf_token' => 'valid-token',
        ]);
        $app = $this->createEngineMock($request);
        $app->expects($this->once())->method('redirect')->with('/profile');

        (new ProfileController($app, $db, $session))->updatePassword();

        $statement = $db->query('SELECT mot_de_passe FROM utilisateur WHERE id = 1');
        $this->assertNotFalse($statement);
        $storedHash = (string) $statement->fetchColumn();
        $this->assertTrue(password_verify('new-password-123', $storedHash));
        $this->assertFalse(password_verify('old-password-123', $storedHash));
    }

    /** @return Engine&MockObject */
    private function createEngineMock(Request $request): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render', 'redirect', 'halt', 'notFound'])
            ->getMock();
        $app->method('request')->willReturn($request);

        return $app;
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE utilisateur (
            id INTEGER PRIMARY KEY,
            nom VARCHAR(50) NOT NULL,
            prenom VARCHAR(50) NOT NULL,
            email VARCHAR(100) NOT NULL UNIQUE,
            email_verified_at DATETIME DEFAULT NULL,
            email_verification_token_hash CHAR(64) DEFAULT NULL,
            email_verification_expires_at DATETIME DEFAULT NULL,
            mot_de_passe VARCHAR(255) NOT NULL,
            role_id TEXT NOT NULL,
            deleted_at DATETIME DEFAULT NULL
        )');
        $statement = $db->prepare('INSERT INTO utilisateur (id, nom, prenom, email, mot_de_passe, role_id)
            VALUES (1, :nom, :prenom, :email, :mot_de_passe, :role_id)');
        $statement->execute([
            'nom' => 'Client',
            'prenom' => 'Test',
            'email' => 'client@example.test',
            'mot_de_passe' => password_hash('old-password-123', PASSWORD_DEFAULT),
            'role_id' => 'client',
        ]);

        return $db;
    }
}
