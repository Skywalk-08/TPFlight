<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\DashboardController;
use App\Model\ClientModel;
use App\Model\DashboardModel;
use App\Model\ServiceModel;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use PHPUnit\Framework\TestCase;

class DashboardControllerTest extends TestCase
{
    /** @dataProvider roleDashboards */
    public function testStaffRoleRendersItsOwnDashboard(string $role, string $action, string $view): void
    {
        $db = $this->createSeededDatabase();
        $session = new Session(['test_mode' => true]);
        $session->set('user_id', 1);
        $session->set('user_role', $role);

        $renderedView = null;
        $renderedData = [];

        $app = $this->createEngineMock(['start_date' => '2026-12-01', 'end_date' => '2026-12-31']);
        $app->expects($this->once())
            ->method('render')
            ->willReturnCallback(static function (string $template, array $data = []) use (&$renderedView, &$renderedData): void {
                $renderedView = $template;
                $renderedData = $data;
            });

        $controller = new DashboardController($app, $session, new DashboardModel($db));
        $controller->{$action}();

        $this->assertSame($view, $renderedView);
        $this->assertSame($role, $renderedData['role'] ?? null);
        $this->assertSame($role, $renderedData['sidebarRole'] ?? null);
        $this->assertSame('/' . $role . '/dashboard', $renderedData['dashboardUrl'] ?? null);
        $this->assertSame('2026-12-01', $renderedData['startDate'] ?? null);
        $this->assertSame('2026-12-31', $renderedData['endDate'] ?? null);
        $this->assertSame(3, $renderedData['appointmentsCount'] ?? null);
        $this->assertSame(110000.0, $renderedData['revenue'] ?? null);
        $this->assertSame(190000.0, $renderedData['periodTotalAmount'] ?? null);
        $this->assertCount(1, $renderedData['pendingAppointments'] ?? []);
        $this->assertSame((new ClientModel($db))->countClients(), $renderedData['totalClients'] ?? null);
        $this->assertSame(count((new ServiceModel($db))->findAllWithCategory()), $renderedData['totalServices'] ?? null);
    }

    public function testReversedDateRangeIsNormalized(): void
    {
        $db = $this->createSeededDatabase();
        $session = new Session(['test_mode' => true]);
        $session->set('user_id', 1);
        $session->set('user_role', 'admin');

        $renderedData = [];
        $app = $this->createEngineMock(['start_date' => '2026-12-31', 'end_date' => '2026-12-01']);
        $app->expects($this->once())
            ->method('render')
            ->willReturnCallback(static function (string $template, array $data = []) use (&$renderedData): void {
                $renderedData = $data;
            });

        (new DashboardController($app, $session, new DashboardModel($db)))->admin();

        $this->assertSame('2026-12-01', $renderedData['startDate'] ?? null);
        $this->assertSame('2026-12-31', $renderedData['endDate'] ?? null);
    }

    public function testLongDateRangeSwitchesChartToMonthlyGranularity(): void
    {
        $db = $this->createSeededDatabase();
        $session = new Session(['test_mode' => true]);
        $session->set('user_id', 1);
        $session->set('user_role', 'praticien');

        $renderedData = [];
        $app = $this->createEngineMock(['start_date' => '2026-01-01', 'end_date' => '2026-12-31']);
        $app->expects($this->once())
            ->method('render')
            ->willReturnCallback(static function (string $template, array $data = []) use (&$renderedData): void {
                $renderedData = $data;
            });

        (new DashboardController($app, $session, new DashboardModel($db)))->praticien();

        $this->assertSame('month', $renderedData['groupBy'] ?? null);
        $this->assertCount(12, $renderedData['chartSeries'] ?? []);
    }

    public function testGuestIsRedirectedToLogin(): void
    {
        $db = $this->createSeededDatabase();
        $session = new Session(['test_mode' => true]);
        $app = $this->createEngineMock();
        $app->expects($this->once())->method('redirect')->with('/auth/login');
        $app->expects($this->never())->method('render');

        (new DashboardController($app, $session, new DashboardModel($db)))->admin();
    }

    public function testAnotherRoleCannotOpenStaffDashboard(): void
    {
        $db = $this->createSeededDatabase();
        $session = new Session(['test_mode' => true]);
        $session->set('user_id', 1);
        $session->set('user_role', 'client');
        $app = $this->createEngineMock();
        $app->expects($this->once())->method('halt')->with(403, 'Accès interdit.', false);
        $app->expects($this->never())->method('render');

        (new DashboardController($app, $session, new DashboardModel($db)))->admin();
    }

    /** @return array<string, array{string, string, string}> */
    public static function roleDashboards(): array
    {
        return [
            'admin' => ['admin', 'admin', 'dashboard/dashboard'],
            'secretaire' => ['secretaire', 'secretaire', 'dashboard/dashboard'],
            'praticien' => ['praticien', 'praticien', 'dashboard/dashboard'],
        ];
    }

    /** @param array<string, string> $queryParams */
    private function createEngineMock(array $queryParams = []): Engine
    {
        $request = new Request();
        $request->query->setData($queryParams);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect', 'halt', 'request'])
            ->getMock();

        $app->method('request')->willReturn($request);

        return $app;
    }

    private function createSeededDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $schema = file_get_contents(dirname(__DIR__, 2) . '/migrations/schema.sql');
        if ($schema === false) {
            throw new \RuntimeException('Unable to read schema.sql');
        }
        $db->exec($schema);
        $db->exec('ALTER TABLE rendez_vous_details ADD COLUMN unit_price DECIMAL(10, 2) NOT NULL DEFAULT 0;');

        $db->exec("
            INSERT INTO role (id, libelle) VALUES
                ('admin', 'Administrateur'),
                ('secretaire', 'Secrétaire'),
                ('praticien', 'Praticien'),
                ('client', 'Client');

            INSERT INTO utilisateur (id, nom, prenom, email, mot_de_passe, role_id) VALUES
                (1, 'Admin', 'Test', 'admin@test.local', 'hash', 'admin'),
                (2, 'Client', 'One', 'c1@test.local', 'hash', 'client'),
                (3, 'Client', 'Deleted', 'c2@test.local', 'hash', 'client');
            UPDATE utilisateur SET deleted_at = '2026-12-01 00:00:00' WHERE id = 3;

            INSERT INTO fiche_client (id, genre, client_id, date_naissance, description) VALUES
                (1, 'Femme', 2, '1995-05-10', 'Active'),
                (2, 'Homme', 3, '1990-01-01', 'Deleted');

            INSERT INTO categorie (id, libelle) VALUES (1, 'Soins');
            INSERT INTO service (id, libelle, prix, categorie_id) VALUES
                (1, 'Consultation', 30000.00, 1),
                (2, 'Détartrage', 80000.00, 1);

            INSERT INTO rendez_vous_statut (id, libelle) VALUES
                (1, 'Planifié'),
                (2, 'Confirmé'),
                (3, 'Terminé'),
                (4, 'Annulé'),
                (5, 'Absent');

            INSERT INTO rendez_vous (id, date_heure, client_id, rendez_vous_statut_id) VALUES
                (1, '2026-12-02 09:00:00', 2, 3),
                (2, '2026-12-03 10:00:00', 2, 3),
                (3, '2026-12-10 11:00:00', 2, 1);

            INSERT INTO rendez_vous_details (id, rendez_vous_id, service_id, unit_price) VALUES
                (1, 1, 2, 80000.00),
                (2, 2, 1, 30000.00),
                (3, 3, 2, 80000.00);
        ");

        return $db;
    }
}
