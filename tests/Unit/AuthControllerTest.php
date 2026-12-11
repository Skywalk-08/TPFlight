<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use App\Utils\Config;
use App\Utils\VerificationEmailLogger;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AuthControllerTest extends TestCase
{
    public function testUnverifiedClientCannotLogIn(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE utilisateur (
            id INTEGER PRIMARY KEY,
            email TEXT NOT NULL,
            mot_de_passe TEXT NOT NULL,
            role_id TEXT NOT NULL,
            email_verified_at DATETIME DEFAULT NULL,
            deleted_at DATETIME DEFAULT NULL
        )');
        $statement = $db->prepare(
            'INSERT INTO utilisateur (id, email, mot_de_passe, role_id)
             VALUES (1, :email, :password, :role)'
        );
        $statement->execute([
            'email' => 'client@example.test',
            'password' => password_hash('correct-password', PASSWORD_DEFAULT),
            'role' => 'client',
        ]);

        $request = new Request();
        $request->method = 'POST';
        $request->data->setData([
            'email' => 'client@example.test',
            'mot_de_passe' => 'correct-password',
            'csrf_token' => 'valid-token',
        ]);
        $app = $this->createEngineMock($request);
        $renderedData = [];
        $app->expects($this->once())
            ->method('render')
            ->with('auth/login', $this->callback(static function (array $data) use (&$renderedData): bool {
                $renderedData = $data;
                return true;
            }));
        $app->expects($this->never())->method('redirect');

        $session = new Session(['test_mode' => true]);
        $session->set('csrf_token', 'valid-token');
        (new AuthController($app, $db, $session, new Config([]), new VerificationEmailLogger()))->login();

        $this->assertTrue($renderedData['verificationRequired'] ?? false);
        $this->assertNull($session->get('user_id'));
        $this->assertNull($session->get('user_role'));
    }

    /** @return Engine&MockObject */
    private function createEngineMock(Request $request): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render', 'redirect', 'halt'])
            ->getMock();
        $app->method('request')->willReturn($request);

        return $app;
    }
}
