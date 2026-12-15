<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\RendezVousController;
use App\Model\HistoriqueRendezVousModel;
use App\Model\RendezVousModel;
use App\Model\RendezVousStatutModel;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use PHPUnit\Framework\TestCase;

class RendezVousControllerTest extends TestCase
{
    public function testTransitionAutoriseeChangeStatutEtCreeHistorique(): void
    {
        $db = $this->createSeededDatabase();
        $session = new Session(['test_mode' => true]);
        $session->set('user_id', 2);
        $session->set('user_role', 'praticien');
        $session->set('csrf_token', 'test-csrf-token');

        $redirectTo = null;
        $app = $this->createEngineMock();
        $app->expects($this->once())
            ->method('redirect')
            ->willReturnCallback(static function (string $url) use (&$redirectTo): void {
                $redirectTo = $url;
            });
        $app->expects($this->never())->method('halt');

        $request = new Request();
        $request->data = (object) [
            'status_id' => 2,
            'csrf_token' => 'test-csrf-token',
            'return_to' => '/rendez-vous/1',
        ];
        $app->method('request')->willReturn($request);

        $controller = new RendezVousController($app, $db, $session);
        $controller->changeStatus('1');

        $this->assertSame('/rendez-vous/1', $redirectTo);

        $rdv = (new RendezVousModel($db))->find(1);
        $this->assertTrue($rdv->isHydrated());
        $this->assertSame(2, (int) $rdv->rendez_vous_statut_id);

        $histo = (new HistoriqueRendezVousModel($db))
            ->eq('rendez_vous_id', 1)
            ->orderByColumn('date_heure', 'DESC')
            ->find();
        $this->assertTrue($histo->isHydrated());
        $this->assertSame(2, (int) $histo->rendez_vous_statut_id);
        $this->assertSame(3, (int) $histo->ancien_rendez_vous_statut_id);
        $this->assertSame(2, (int) $histo->utilisateur_id);
    }

    public function testTransitionNonAutoriseeEstRejeteeSansChangement(): void
    {
        $db = $this->createSeededDatabase();
        $session = new Session(['test_mode' => true]);
        $session->set('user_id', 2);
        $session->set('user_role', 'praticien');
        $session->set('csrf_token', 'test-csrf-token');

        $redirectTo = null;
        $app = $this->createEngineMock();
        $app->expects($this->once())
            ->method('redirect')
            ->willReturnCallback(static function (string $url) use (&$redirectTo): void {
                $redirectTo = $url;
            });
        $app->expects($this->never())->method('halt');

        $request = new Request();
        $request->data = (object) [
            'status_id' => 1,
            'csrf_token' => 'test-csrf-token',
            'return_to' => '/rendez-vous/1',
        ];
        $app->method('request')->willReturn($request);

        $controller = new RendezVousController($app, $db, $session);
        $controller->changeStatus('1');

        $this->assertSame('/rendez-vous/1', $redirectTo);

        $rdv = (new RendezVousModel($db))->find(1);
        $this->assertTrue($rdv->isHydrated());
        $this->assertSame(3, (int) $rdv->rendez_vous_statut_id);
    }

    public function testClientNePeutAnnulerQueDepuisPlanifie(): void
    {
        $db = $this->createSeededDatabase();
        $session = new Session(['test_mode' => true]);
        $session->set('user_id', 4);
        $session->set('user_role', 'client');
        $session->set('csrf_token', 'test-csrf-token');

        $redirectTo = null;
        $app = $this->createEngineMock();
        $app->expects($this->once())
            ->method('redirect')
            ->willReturnCallback(static function (string $url) use (&$redirectTo): void {
                $redirectTo = $url;
            });
        $app->expects($this->never())->method('halt');

        $request = new Request();
        $request->data = (object) [
            'status_id' => 4,
            'csrf_token' => 'test-csrf-token',
            'return_to' => '/rendez-vous/1',
        ];
        $app->method('request')->willReturn($request);

        $controller = new RendezVousController($app, $db, $session);
        $controller->changeStatus('1');

        $this->assertSame('/rendez-vous/1', $redirectTo);
        $rdv = (new RendezVousModel($db))->find(1);
        $this->assertSame(3, (int) $rdv->rendez_vous_statut_id);
    }

    /** @return array<string, array{int, list<string>}> */
    public static function allowedNextPraticienProvider(): array
    {
        return [
            'depuis Planifié' => [1, ['Confirmé', 'Annulé']],
            'depuis Confirmé' => [2, ['Terminé', 'Annulé', 'Absent']],
            'depuis Terminé' => [3, []],
        ];
    }

    /**
     * @dataProvider allowedNextPraticienProvider
     * @param int $statutId
     * @param list<string> $expected
     */
    public function testAllowedNextPraticien(int $statutId, array $expected): void
    {
        $db = $this->createSeededDatabase();
        $statutModel = new RendezVousStatutModel($db);
        $statut = $statutModel->find($statutId);
        $this->assertTrue($statut->isHydrated());

        $result = $statutModel->allowedNext((string) $statut->libelle, 'praticien');
        $this->assertSame($expected, $result);
    }

    public function testAllowedNextClient(): void
    {
        $db = $this->createSeededDatabase();
        $statutModel = new RendezVousStatutModel($db);
        $statut = $statutModel->find(1);
        $this->assertTrue($statut->isHydrated());

        $result = $statutModel->allowedNext((string) $statut->libelle, 'client');
        $this->assertSame(['Annulé'], $result);
    }

    public function testIsTransitionAllowed(): void
    {
        $db = $this->createSeededDatabase();
        $statutModel = new RendezVousStatutModel($db);

        $this->assertTrue($statutModel->isTransitionAllowed('Planifié', 'Confirmé', 'praticien'));
        $this->assertFalse($statutModel->isTransitionAllowed('Terminé', 'Planifié', 'praticien'));
        $this->assertTrue($statutModel->isTransitionAllowed('Planifié', 'Annulé', 'client'));
        $this->assertFalse($statutModel->isTransitionAllowed('Confirmé', 'Annulé', 'client'));
    }

    private function createEngineMock(): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect', 'halt', 'notFound', 'request'])
            ->getMock();
        $app->method('request')->willReturn(new Request());

        return $app;
    }

    private function createSeededDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');

        $db->exec('CREATE TABLE role (id TEXT PRIMARY KEY, libelle VARCHAR(50) NOT NULL UNIQUE);');
        $db->exec("INSERT INTO role (id, libelle) VALUES
            ('admin', 'Administrateur'),
            ('praticien', 'Praticien'),
            ('secretaire', 'Secrétaire'),
            ('client', 'Client');");

        $db->exec('CREATE TABLE utilisateur (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nom VARCHAR(50) NOT NULL,
            prenom VARCHAR(50) NOT NULL,
            email VARCHAR(100) NOT NULL UNIQUE,
            mot_de_passe VARCHAR(255) NOT NULL,
            role_id TEXT NOT NULL,
            deleted_at DATETIME DEFAULT NULL,
            FOREIGN KEY (role_id) REFERENCES role(id)
        );');
        $db->exec("INSERT INTO utilisateur (id, nom, prenom, email, mot_de_passe, role_id) VALUES
            (1, 'Admin', 'Test', 'admin@test.local', 'hash', 'admin'),
            (2, 'Praticien', 'Test', 'p@test.local', 'hash', 'praticien'),
            (4, 'Client', 'One', 'c@test.local', 'hash', 'client');");

        $db->exec('CREATE TABLE rendez_vous_statut (id INTEGER PRIMARY KEY AUTOINCREMENT, libelle VARCHAR(50) NOT NULL);');
        $db->exec("INSERT INTO rendez_vous_statut (id, libelle) VALUES
            (1, 'Planifié'),
            (2, 'Confirmé'),
            (3, 'Terminé'),
            (4, 'Annulé'),
            (5, 'Absent');");

        $db->exec('CREATE TABLE rendez_vous (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            date_heure DATETIME NOT NULL,
            client_id INT NOT NULL,
            rendez_vous_statut_id INT,
            FOREIGN KEY (client_id) REFERENCES utilisateur(id),
            FOREIGN KEY (rendez_vous_statut_id) REFERENCES rendez_vous_statut(id)
        );');
        $db->exec("INSERT INTO rendez_vous (id, date_heure, client_id, rendez_vous_statut_id) VALUES
            (1, '2026-12-02 09:00:00', 4, 3);");

        $db->exec('CREATE TABLE historique_rendez_vous (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            rendez_vous_id INT,
            date_heure DATETIME NOT NULL,
            rendez_vous_statut_id INT,
            utilisateur_id INT,
            ancien_rendez_vous_statut_id INT,
            FOREIGN KEY (rendez_vous_id) REFERENCES rendez_vous(id),
            FOREIGN KEY (rendez_vous_statut_id) REFERENCES rendez_vous_statut(id)
        );');

        return $db;
    }
}
