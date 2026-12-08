<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\AuthenticatedMiddleware;
use App\Middleware\ClientAccessMiddleware;
use App\Middleware\ClientsAccessMiddleware;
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

    private function createEngineMock(): Engine
    {
        return $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'halt'])
            ->getMock();
    }
}
