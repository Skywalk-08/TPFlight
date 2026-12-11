<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\AuthenticatedMiddleware;
use App\Middleware\ClientAccessMiddleware;
use App\Middleware\ClientsAccessMiddleware;
use App\Middleware\EmailVerifiedMiddleware;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class RoleAccessMiddlewareTest extends TestCase
{
    public function testAuthenticatedMiddlewareRedirectsGuests(): void
    {
        $app = $this->createEngineMock();
        $app->expects($this->once())->method('redirect')->with('/auth/login');
        $session = new Session(['test_mode' => true]);

        $middleware = new AuthenticatedMiddleware($app, $session);

        $this->assertFalse($middleware->before([]));
    }

    public function testClientsMiddlewareAllowsStaffRoles(): void
    {
        $session = new Session(['test_mode' => true]);
        $session->set('user_id', 10);
        $session->set('user_role', 'praticien');
        $app = $this->createEngineMock();

        $middleware = new ClientsAccessMiddleware($app, $session);

        $this->assertTrue($middleware->before([]));
    }

    public function testClientsMiddlewareAllowsClientRole(): void
    {
        $session = new Session(['test_mode' => true]);
        $session->set('user_id', 10);
        $session->set('user_role', 'client');
        $app = $this->createEngineMock();

        $middleware = new ClientsAccessMiddleware($app, $session);

        $this->assertTrue($middleware->before([]));
    }

    public function testClientMiddlewareRejectsStaffRole(): void
    {
        $session = new Session(['test_mode' => true]);
        $session->set('user_id', 10);
        $session->set('user_role', 'admin');
        $app = $this->createEngineMock();
        $app->expects($this->once())->method('halt')->with(403, 'Accès interdit.', false);

        $middleware = new ClientAccessMiddleware($app, $session);

        $this->assertFalse($middleware->before([]));
    }

    public function testEmailVerificationMiddlewareRedirectsAndClearsUnverifiedClientSession(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE utilisateur (
            id INTEGER PRIMARY KEY,
            deleted_at DATETIME DEFAULT NULL,
            email_verified_at DATETIME DEFAULT NULL
        )');
        $db->runQuery('INSERT INTO utilisateur (id) VALUES (10)');

        $session = new Session(['test_mode' => true]);
        $session->set('user_id', 10);
        $session->set('user_role', 'client');
        $app = $this->createEngineMock();
        $app->expects($this->once())
            ->method('redirect')
            ->with('/auth/login?verification_required=1');

        $middleware = new EmailVerifiedMiddleware($app, $session, $db);

        $this->assertFalse($middleware->before([]));
        $this->assertNull($session->get('user_id'));
    }

    public function testEmailVerificationMiddlewareAllowsVerifiedClientAndStaff(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE utilisateur (
            id INTEGER PRIMARY KEY,
            deleted_at DATETIME DEFAULT NULL,
            email_verified_at DATETIME DEFAULT NULL
        )');
        $db->runQuery('INSERT INTO utilisateur (id, email_verified_at) VALUES (10, ?)', ['2026-12-11 12:00:00']);
        $app = $this->createEngineMock();
        $session = new Session(['test_mode' => true]);
        $session->set('user_id', 10);
        $session->set('user_role', 'client');
        $middleware = new EmailVerifiedMiddleware($app, $session, $db);

        $this->assertTrue($middleware->before([]));

        $staffSession = new Session(['test_mode' => true]);
        $staffSession->set('user_id', 99);
        $staffSession->set('user_role', 'admin');
        $staffMiddleware = new EmailVerifiedMiddleware($app, $staffSession, $db);

        $this->assertTrue($staffMiddleware->before([]));
    }

    private function createEngineMock(): Engine
    {
        return $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'halt'])
            ->getMock();
    }
}
