<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\DashboardController;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class DashboardControllerTest extends TestCase
{
    /** @dataProvider roleDashboards */
    public function testStaffRoleRendersItsOwnDashboard(string $role, string $action, string $view): void
    {
        $session = new Session(['test_mode' => true]);
        $session->set('user_id', 1);
        $session->set('user_role', $role);
        $app = $this->createEngineMock();
        $app->expects($this->once())->method('render')->with($view);

        $controller = new DashboardController($app, $session);
        $controller->{$action}();
    }

    public function testGuestIsRedirectedToLogin(): void
    {
        $session = new Session(['test_mode' => true]);
        $app = $this->createEngineMock();
        $app->expects($this->once())->method('redirect')->with('/auth/login');
        $app->expects($this->never())->method('render');

        (new DashboardController($app, $session))->admin();
    }

    public function testAnotherRoleCannotOpenStaffDashboard(): void
    {
        $session = new Session(['test_mode' => true]);
        $session->set('user_id', 1);
        $session->set('user_role', 'client');
        $app = $this->createEngineMock();
        $app->expects($this->once())->method('halt')->with(403, 'Accès interdit.', false);
        $app->expects($this->never())->method('render');

        (new DashboardController($app, $session))->admin();
    }

    /** @return array<string, array{string, string, string}> */
    public static function roleDashboards(): array
    {
        return [
            'admin' => ['admin', 'admin', 'dashboard/admin'],
            'secretaire' => ['secretaire', 'secretaire', 'dashboard/secretaire'],
            'praticien' => ['praticien', 'praticien', 'dashboard/praticien'],
        ];
    }

    private function createEngineMock(): Engine
    {
        return $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect', 'halt'])
            ->getMock();
    }
}
