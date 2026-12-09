<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\RendezVousDetailsModel;
use App\Model\HistoriqueRendezVousModel;
use App\Model\RendezVousModel;
use App\Model\RendezVousStatutModel;
use App\Model\ServiceModel;
use DateTimeImmutable;
use DateTimeZone;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class RendezVousController
{
    private Engine $app;
    private SimplePdo $db;
    private ServiceModel $services;
    private Session $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->services = new ServiceModel($db);
        $this->session = $session;
    }

    public function booking(): void
    {
        if ($this->session->get('user_role') !== 'client' || empty($this->session->get('user_id'))) {
            $this->app->halt(403, 'Seuls les clients connectés peuvent demander un rendez-vous.', false);
            return;
        }

        if ($this->app->request()->method === 'POST') {
            $this->create();
            return;
        }

        $created = (string) ($this->app->request()->query->created ?? '') === '1';
        $bookingTotal = null;
        if ($created) {
            $savedTotal = $this->session->get('booking_total');
            $this->session->delete('booking_total');
            $bookingTotal = is_string($savedTotal) ? $savedTotal : null;
        }

        $this->renderForm('', '', [], null, $created, $bookingTotal);
    }

    public function index(): void
    {
        $role = $this->session->get('user_role');
        if (empty($this->session->get('user_id'))) {
            $this->app->redirect('/auth/login');
            return;
        }
        if (!in_array($role, ['client', 'admin', 'praticien', 'secretaire'], true)) {
            $this->app->halt(403, 'Accès interdit.', false);
            return;
        }

        $sortColumns = ['id', 'date_heure', 'services', 'total', 'statut'];
        if ($role !== 'client') {
            $sortColumns[] = 'client';
        }
        $requestedSort = (string) ($this->app->request()->query->sort ?? 'date_heure');
        $sort = in_array($requestedSort, $sortColumns, true) ? $requestedSort : 'date_heure';
        $direction = strtolower((string) ($this->app->request()->query->direction ?? 'asc')) === 'desc' ? 'desc' : 'asc';

        $query = new RendezVousModel($this->db);
        if ($role === 'client') {
            $query->eq('client_id', (int) $this->session->get('user_id'));
        }
        $appointments = $query->with(['status', 'details', 'client'])->findAll();

        $statusesByLabel = [];
        foreach ((new RendezVousStatutModel($this->db))->findAll() as $status) {
            $statusesByLabel[(string) $status->libelle] = [
                'id' => (int) $status->id,
                'libelle' => (string) $status->libelle,
            ];
        }

        $appointmentRows = [];
        foreach ($appointments as $appointment) {
            $currentStatus = $appointment->status;
            $currentLabel = $currentStatus ? (string) $currentStatus->libelle : '';
            $allowedLabels = $this->allowedTransitions($currentLabel, (string) $role);
            $availableStatuses = [];
            foreach ($allowedLabels as $label) {
                if (isset($statusesByLabel[$label])) {
                    $availableStatuses[] = $statusesByLabel[$label];
                }
            }

            $appointmentRows[] = [
                'appointment' => $appointment,
                'details' => $appointment->details,
                'statusLabel' => $currentLabel,
                'availableStatuses' => $availableStatuses,
                'total' => (new RendezVousDetailsModel($this->db))
                    ->calculateTotalForAppointment((int) $appointment->id),
            ];
        }

        usort($appointmentRows, static function (array $left, array $right) use ($sort, $direction): int {
            $leftAppointment = $left['appointment'];
            $rightAppointment = $right['appointment'];
            if ($sort === 'date_heure') {
                $comparison = strcmp((string) $leftAppointment->date_heure, (string) $rightAppointment->date_heure);
            } elseif ($sort === 'client') {
                $leftClient = $leftAppointment->client;
                $rightClient = $rightAppointment->client;
                $leftName = $leftClient ? $leftClient->nom . ' ' . $leftClient->prenom : '';
                $rightName = $rightClient ? $rightClient->nom . ' ' . $rightClient->prenom : '';
                $comparison = strcasecmp((string) $leftName, (string) $rightName);
            } elseif ($sort === 'services') {
                $leftNames = [];
                foreach ($left['details'] as $detail) {
                    $leftNames[] = (string) ($detail->service ? $detail->service->libelle : '');
                }
                $rightNames = [];
                foreach ($right['details'] as $detail) {
                    $rightNames[] = (string) ($detail->service ? $detail->service->libelle : '');
                }
                $comparison = strcasecmp(implode(', ', $leftNames), implode(', ', $rightNames));
            } elseif ($sort === 'total') {
                $comparison = (float) $left['total'] <=> (float) $right['total'];
            } elseif ($sort === 'statut') {
                $comparison = strcasecmp((string) $left['statusLabel'], (string) $right['statusLabel']);
            } else {
                $comparison = (int) $leftAppointment->id <=> (int) $rightAppointment->id;
            }

            if ($comparison === 0) {
                $comparison = (int) $leftAppointment->id <=> (int) $rightAppointment->id;
            }
            return $direction === 'desc' ? -$comparison : $comparison;
        });

        $message = $this->session->get('rdv_status_message');
        $this->session->delete('rdv_status_message');

        $this->app->render('rdv/index', [
            'appointments' => $appointmentRows,
            'statuses' => $statusesByLabel,
            'csrfToken' => $this->getCsrfToken(),
            'message' => is_string($message) ? $message : null,
            'isClient' => $role === 'client',
            'sort' => $sort,
            'direction' => $direction,
            'sidebarRole' => (string) $role,
            'activeNav' => 'appointments',
        ]);
    }

    public function details(string $id): void
    {
        $role = $this->session->get('user_role');
        $userId = (int) $this->session->get('user_id');
        if ($userId < 1) {
            $this->app->redirect('/auth/login');
            return;
        }
        if (!in_array($role, ['client', 'admin', 'praticien', 'secretaire'], true)) {
            $this->app->halt(403, 'Accès interdit.', false);
            return;
        }
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->notFound();
            return;
        }

        $appointment = (new RendezVousModel($this->db))
            ->with(['status', 'details', 'client'])
            ->find((int) $id);
        if (!$appointment->isHydrated()) {
            $this->app->notFound();
            return;
        }
        if ($role === 'client' && (int) $appointment->client_id !== $userId) {
            $this->app->halt(403, 'Vous ne pouvez consulter que vos rendez-vous.', false);
            return;
        }

        $currentStatus = $appointment->status;
        $currentLabel = $currentStatus ? (string) $currentStatus->libelle : '';
        $availableStatuses = [];
        foreach ($this->allowedTransitions($currentLabel, (string) $role) as $label) {
            $status = (new RendezVousStatutModel($this->db))->eq('libelle', $label)->find();
            if ($status->isHydrated()) {
                $availableStatuses[] = [
                    'id' => (int) $status->id,
                    'libelle' => (string) $status->libelle,
                ];
            }
        }

        $history = (new HistoriqueRendezVousModel($this->db))
            ->eq('rendez_vous_id', (int) $id)
            ->with('status')
            ->orderByColumn('date_heure')
            ->findAll();
        $message = $this->session->get('rdv_status_message');
        $this->session->delete('rdv_status_message');

        $this->app->render('rdv/details', [
            'appointment' => $appointment,
            'client' => $appointment->client,
            'details' => $appointment->details,
            'statusLabel' => $currentLabel,
            'availableStatuses' => $availableStatuses,
            'total' => (new RendezVousDetailsModel($this->db))->calculateTotalForAppointment((int) $id),
            'history' => $history,
            'csrfToken' => $this->getCsrfToken(),
            'message' => is_string($message) ? $message : null,
            'isClient' => $role === 'client',
            'sidebarRole' => (string) $role,
            'activeNav' => 'appointments',
        ]);
    }

    public function changeStatus(string $id): void
    {
        $role = (string) $this->session->get('user_role');
        $userId = (int) $this->session->get('user_id');
        if ($userId < 1) {
            $this->app->redirect('/auth/login');
            return;
        }
        if (!in_array($role, ['client', 'admin', 'praticien', 'secretaire'], true)) {
            $this->app->halt(403, 'Accès interdit.', false);
            return;
        }

        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->notFound();
            return;
        }

        $data = $this->app->request()->data;
        if (!$this->hasValidCsrfToken($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Jeton de sécurité invalide.', false);
            return;
        }

        $targetStatusId = filter_var($data->status_id ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($targetStatusId === false) {
            $this->setStatusMessage('Le statut demandé est invalide.');
            $this->app->redirect('/rendez-vous');
            return;
        }

        $appointment = (new RendezVousModel($this->db))->find((int) $id);
        if (!$appointment->isHydrated()) {
            $this->app->notFound();
            return;
        }

        if ($role === 'client' && (int) $appointment->client_id !== $userId) {
            $this->app->halt(403, 'Vous ne pouvez modifier que vos rendez-vous.', false);
            return;
        }

        $currentStatus = (new RendezVousStatutModel($this->db))->find((int) $appointment->rendez_vous_statut_id);
        $targetStatus = (new RendezVousStatutModel($this->db))->find((int) $targetStatusId);
        if (!$currentStatus->isHydrated() || !$targetStatus->isHydrated()) {
            $this->setStatusMessage('Le statut demandé est introuvable.');
            $this->app->redirect('/rendez-vous');
            return;
        }

        $allowed = $this->allowedTransitions((string) $currentStatus->libelle, $role);
        if (!in_array((string) $targetStatus->libelle, $allowed, true)) {
            $this->setStatusMessage('Cette transition de statut n’est pas autorisée.');
            $this->app->redirect('/rendez-vous');
            return;
        }

        try {
            $this->db->transaction(function () use ($appointment, $targetStatus, $id): void {
                $appointment->rendez_vous_statut_id = (int) $targetStatus->id;
                $appointment->save();

                $history = new HistoriqueRendezVousModel($this->db);
                $history->rendez_vous_id = (int) $id;
                $history->date_heure = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
                $history->rendez_vous_statut_id = (int) $targetStatus->id;
                $history->insert();
            });
        } catch (\Throwable $exception) {
            $this->setStatusMessage('Le statut n’a pas pu être mis à jour.');
            $this->app->redirect('/rendez-vous');
            return;
        }

        $this->setStatusMessage('Le statut du rendez-vous a été mis à jour.');
        $this->app->redirect('/rendez-vous');
    }

    public function statusGet(string $id): void
    {
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->notFound();
            return;
        }

        $this->app->redirect('/rendez-vous');
    }

    private function create(): void
    {
        $data = $this->app->request()->data;
        $date = trim((string) ($data->date ?? ''));
        $time = trim((string) ($data->heure ?? ''));
        $rawServiceIds = $data->service_ids ?? [];

        if (!$this->hasValidCsrfToken($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Jeton de sécurité invalide.', false);
            return;
        }

        $serviceIds = $this->normalizeServiceIds($rawServiceIds);
        if ($serviceIds === null || $serviceIds === []) {
            $this->renderForm($date, $time, [], 'Choisissez au moins un service valide.');
            return;
        }

        $dateTime = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . $time);
        $dateErrors = DateTimeImmutable::getLastErrors();
        if (
            $dateTime === false
            || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
            || $dateTime->format('Y-m-d') !== $date
            || $dateTime->format('H:i') !== $time
            || $dateTime <= new DateTimeImmutable('now', new DateTimeZone(date_default_timezone_get()))
        ) {
            $this->renderForm($date, $time, $serviceIds, 'Choisissez une date et une heure futures valides.');
            return;
        }

        $servicePrices = [];
        foreach ($serviceIds as $serviceId) {
            $service = (new ServiceModel($this->db))->find($serviceId);
            if (!$service->isHydrated()) {
                $this->renderForm($date, $time, $serviceIds, 'Un des services sélectionnés n’existe plus.');
                return;
            }
            $servicePrices[$serviceId] = (float) $service->prix;
        }

        $status = (new RendezVousStatutModel($this->db))
            ->eq('libelle', 'Planifié')
            ->find();
        if (!$status->isHydrated()) {
            $this->renderForm($date, $time, $serviceIds, 'Le statut initial du rendez-vous est indisponible.');
            return;
        }

        try {
            $bookingTotal = (string) $this->db->transaction(function () use ($dateTime, $serviceIds, $servicePrices, $status): string {
                $rendezVous = new RendezVousModel($this->db);
                $rendezVous->client_id = (int) $this->session->get('user_id');
                $rendezVous->date_heure = $dateTime->format('Y-m-d H:i:s');
                $rendezVous->rendez_vous_statut_id = (int) $status->id;
                $rendezVous->insert();

                $history = new HistoriqueRendezVousModel($this->db);
                $history->rendez_vous_id = (int) $rendezVous->id;
                $history->date_heure = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
                $history->rendez_vous_statut_id = (int) $status->id;
                $history->insert();

                $bookingTotal = '0.00';
                foreach ($serviceIds as $serviceId) {
                    $detail = new RendezVousDetailsModel($this->db);
                    $detail->rendez_vous_id = (int) $rendezVous->id;
                    $detail->service_id = $serviceId;
                    $detail->unit_price = $servicePrices[$serviceId];
                    $detail->insert();

                    $bookingTotal = $detail->calculateTotalForAppointment((int) $rendezVous->id);
                }

                return $bookingTotal;
            });
        } catch (\Throwable $exception) {
            $this->renderForm($date, $time, $serviceIds, 'La réservation a échoué. Veuillez réessayer.');
            return;
        }

        $this->session->set('booking_total', $bookingTotal);
        $this->app->redirect('/rendez-vous/booking?created=1');
    }

    /** @param mixed $rawServiceIds
     *  @return array<int, int>|null
     */
    private function normalizeServiceIds($rawServiceIds): ?array
    {
        if (!is_array($rawServiceIds)) {
            return null;
        }

        $serviceIds = [];
        foreach ($rawServiceIds as $rawId) {
            $serviceId = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($serviceId === false) {
                return null;
            }
            $serviceIds[] = (int) $serviceId;
        }

        return array_values(array_unique($serviceIds));
    }

    /** @return array<int, string> */
    private function allowedTransitions(string $currentStatus, string $role): array
    {
        if ($role === 'client') {
            return $currentStatus === 'Planifié' ? ['Annulé'] : [];
        }

        $transitions = [
            'Planifié' => ['Confirmé', 'Annulé'],
            'Confirmé' => ['Terminé', 'Annulé', 'Absent'],
            'Terminé' => [],
            'Annulé' => [],
            'Absent' => [],
        ];

        return $transitions[$currentStatus] ?? [];
    }

    private function setStatusMessage(string $message): void
    {
        $this->session->set('rdv_status_message', $message);
    }

    /** @param array<int, int> $selectedServiceIds */
    private function renderForm(string $date,string $time,array $selectedServiceIds,?string $error,bool $created = false,?string $bookingTotal = null): void
    {
        $this->app->render('rdv/bookingRDV', [
            'services' => $this->services->findAllWithCategory(),
            'date' => $date,
            'heure' => $time,
            'selectedServiceIds' => array_map('strval', $selectedServiceIds),
            'csrfToken' => $this->getCsrfToken(),
            'error' => $error,
            'created' => $created,
            'bookingTotal' => $bookingTotal,
            'sidebarRole' => 'client',
            'activeNav' => 'booking',
        ]);
    }

    private function getCsrfToken(): string
    {
        $token = $this->session->get('csrf_token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf_token', $token);
        }

        return $token;
    }

    /** @param mixed $token */
    private function hasValidCsrfToken($token): bool
    {
        $savedToken = $this->session->get('csrf_token');

        return is_string($token)
            && is_string($savedToken)
            && hash_equals($savedToken, $token);
    }
}
