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
    private Session $sessionPerson;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->services = new ServiceModel($db);
        $this->sessionPerson = $session;
    }

    public function booking(): void
    {
        if ($this->sessionPerson->get('user_role') !== 'client' || empty($this->sessionPerson->get('user_id'))) {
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
            $savedTotal = $this->sessionPerson->get('booking_total');
            $this->sessionPerson->delete('booking_total');
            $bookingTotal = is_string($savedTotal) ? $savedTotal : null;
        }

        $this->renderForm('', '', [], [], null, $created, $bookingTotal);
    }

    public function index(): void
    {
        $role = $this->sessionPerson->get('user_role');
        if (empty($this->sessionPerson->get('user_id'))) {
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
        $search = substr(trim((string) ($this->app->request()->query->q ?? '')), 0, 100);

        $statusesByLabel = [];
        $statusIds = [];
        foreach ((new RendezVousStatutModel($this->db))->findAll() as $status) {
            $statusId = (int) $status->id;
            $label = (string) $status->libelle;
            $statusesByLabel[$label] = ['id' => $statusId, 'libelle' => $label];
            $statusIds[] = $statusId;
        }
        $statusFilter = filter_var($this->app->request()->query->status ?? null, FILTER_VALIDATE_INT);
        $statusFilter = $statusFilter !== false && in_array((int) $statusFilter, $statusIds, true)
            ? (int) $statusFilter
            : null;
        $dateFrom = $this->validFilterDate((string) ($this->app->request()->query->date_from ?? ''));
        $dateTo = $this->validFilterDate((string) ($this->app->request()->query->date_to ?? ''));
        if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }
        $timeFrom = $this->validFilterTime((string) ($this->app->request()->query->time_from ?? ''));
        $timeTo = $this->validFilterTime((string) ($this->app->request()->query->time_to ?? ''));
        if ($timeFrom !== '' && $timeTo !== '' && $timeFrom > $timeTo) {
            [$timeFrom, $timeTo] = [$timeTo, $timeFrom];
        }
        $serviceOptions = (new ServiceModel($this->db))->findAllWithCategory();
        $statutModel = new RendezVousStatutModel($this->db);
        $serviceIds = [];
        foreach ($serviceOptions as $serviceOption) {
            $serviceIds[] = (int) $serviceOption->id;
        }
        $serviceFilter = filter_var($this->app->request()->query->service_id ?? null, FILTER_VALIDATE_INT);
        $serviceFilter = $serviceFilter !== false && in_array((int) $serviceFilter, $serviceIds, true)
            ? (int) $serviceFilter
            : null;
        $minTotal = filter_var($this->app->request()->query->min_total ?? null, FILTER_VALIDATE_FLOAT);
        $maxTotal = filter_var($this->app->request()->query->max_total ?? null, FILTER_VALIDATE_FLOAT);
        $minTotal = $minTotal !== false && $minTotal >= 0 ? $minTotal : null;
        $maxTotal = $maxTotal !== false && $maxTotal >= 0 ? $maxTotal : null;
        if ($minTotal !== null && $maxTotal !== null && $minTotal > $maxTotal) {
            [$minTotal, $maxTotal] = [$maxTotal, $minTotal];
        }

        $query = new RendezVousModel($this->db);
        if ($role === 'client') {
            $query->eq('client_id', (int) $this->sessionPerson->get('user_id'));
        }
        if ($statusFilter !== null) {
            $query->eq('rendez_vous_statut_id', $statusFilter);
        }
        if ($dateFrom !== '') {
            $query->gte('date_heure', $dateFrom . ' 00:00:00');
        }
        if ($dateTo !== '') {
            $query->lte('date_heure', $dateTo . ' 23:59:59');
        }
        $appointments = $query->with(['status', 'details', 'client'])->findAll();

        $appointmentRows = [];
        foreach ($appointments as $appointment) {
            $currentStatus = $appointment->status;
            $currentLabel = $currentStatus ? (string) $currentStatus->libelle : '';
            $allowedLabels = $statutModel->allowedNext($currentLabel, (string) $role);
            $availableStatuses = [];
            foreach ($allowedLabels as $label) {
                if (isset($statusesByLabel[$label])) {
                    $availableStatuses[] = $statusesByLabel[$label];
                }
            }

            $appointmentTime = substr((string) $appointment->date_heure, 11, 5);
            if ($timeFrom !== '' && $appointmentTime < $timeFrom) {
                continue;
            }
            if ($timeTo !== '' && $appointmentTime > $timeTo) {
                continue;
            }
            $details = $appointment->details;
            if ($serviceFilter !== null) {
                $hasSelectedService = false;
                foreach ($details as $detail) {
                    if ((int) $detail->service_id === $serviceFilter) {
                        $hasSelectedService = true;
                        break;
                    }
                }
                if (!$hasSelectedService) {
                    continue;
                }
            }
            if ($search !== '') {
                $client = $appointment->client;
                $searchableValues = [
                    (string) $appointment->id,
                    (string) $appointment->date_heure,
                    $currentLabel,
                    $client ? (string) $client->nom : '',
                    $client ? (string) $client->prenom : '',
                    $client ? (string) $client->email : '',
                ];
                foreach ($details as $detail) {
                    $searchableValues[] = $detail->service ? (string) $detail->service->libelle : '';
                }
                $matchesSearch = false;
                foreach ($searchableValues as $searchableValue) {
                    if (stripos($searchableValue, $search) !== false) {
                        $matchesSearch = true;
                        break;
                    }
                }
                if (!$matchesSearch) {
                    continue;
                }
            }
            $total = (new RendezVousDetailsModel($this->db))
                ->calculateTotalForAppointment((int) $appointment->id);
            if ($minTotal !== null && (float) $total < $minTotal) {
                continue;
            }
            if ($maxTotal !== null && (float) $total > $maxTotal) {
                continue;
            }

            $appointmentRows[] = [
                'appointment' => $appointment,
                'details' => $details,
                'statusLabel' => $currentLabel,
                'availableStatuses' => $availableStatuses,
                'total' => $total,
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

        $message = $this->sessionPerson->get('rdv_status_message');
        $this->sessionPerson->delete('rdv_status_message');
        $statusErrors = $this->sessionPerson->get('rdv_status_errors');
        $this->sessionPerson->delete('rdv_status_errors');
        $statusValues = $this->sessionPerson->get('rdv_status_values');
        $this->sessionPerson->delete('rdv_status_values');

        $currentQueryParams = array_filter([
            'sort' => $sort,
            'direction' => $direction,
            'q' => $search !== '' ? $search : null,
            'status' => $statusFilter,
            'date_from' => $dateFrom !== '' ? $dateFrom : null,
            'date_to' => $dateTo !== '' ? $dateTo : null,
            'time_from' => $timeFrom !== '' ? $timeFrom : null,
            'time_to' => $timeTo !== '' ? $timeTo : null,
            'service_id' => $serviceFilter,
            'min_total' => $minTotal,
            'max_total' => $maxTotal,
        ], static function ($value): bool {
            return $value !== null && $value !== '';
        });
        $currentListUrl = '/rendez-vous' . ($currentQueryParams !== [] ? '?' . http_build_query($currentQueryParams) : '');

        $this->app->render('rdv/index', [
            'appointments' => $appointmentRows,
            'statuses' => $statusesByLabel,
            'csrfToken' => $this->getCsrfToken(),
            'message' => is_string($message) ? $message : null,
            'isClient' => $role === 'client',
            'sort' => $sort,
            'direction' => $direction,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'timeFrom' => $timeFrom,
            'timeTo' => $timeTo,
            'serviceOptions' => $serviceOptions,
            'serviceFilter' => $serviceFilter,
            'minTotal' => $minTotal,
            'maxTotal' => $maxTotal,
            'currentListUrl' => $currentListUrl,
            'sidebarRole' => (string) $role,
            'activeNav' => 'appointments',
            'statusErrors' => is_array($statusErrors) ? $statusErrors : [],
            'statusValues' => is_array($statusValues) ? $statusValues : [],
        ]);
    }

    private function validFilterDate(string $date): string
    {
        if ($date === '') {
            return '';
        }
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $errors = DateTimeImmutable::getLastErrors();
        if ($parsed === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return '';
        }
        return $parsed->format('Y-m-d') === $date ? $date : '';
    }

    private function validFilterTime(string $time): string
    {
        if ($time === '') {
            return '';
        }
        $parsed = DateTimeImmutable::createFromFormat('!H:i', $time);
        $errors = DateTimeImmutable::getLastErrors();
        if ($parsed === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return '';
        }
        return $parsed->format('H:i') === $time ? $time : '';
    }

    public function details(string $id): void
    {
        $role = $this->sessionPerson->get('user_role');
        $userId = (int) $this->sessionPerson->get('user_id');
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
        $statutModel = new RendezVousStatutModel($this->db);
        $availableStatuses = [];
        foreach ($statutModel->allowedNext($currentLabel, (string) $role) as $label) {
            $status = $statutModel->eq('libelle', $label)->find();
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
        $message = $this->sessionPerson->get('rdv_status_message');
        $this->sessionPerson->delete('rdv_status_message');
        $statusErrors = $this->sessionPerson->get('rdv_status_errors');
        $this->sessionPerson->delete('rdv_status_errors');
        $statusValues = $this->sessionPerson->get('rdv_status_values');
        $this->sessionPerson->delete('rdv_status_values');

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
            'statusErrors' => is_array($statusErrors) ? $statusErrors : [],
            'statusValues' => is_array($statusValues) ? $statusValues : [],
        ]);
    }

    public function changeStatus(string $id): void
    {
        $role = (string) $this->sessionPerson->get('user_role');
        $userId = (int) $this->sessionPerson->get('user_id');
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
        $detailsPath = '/rendez-vous/' . $id;
        $rawReturnTo = trim((string) ($data->return_to ?? ''));
        $returnTo = $this->resolveSafeReturnTo($rawReturnTo, $detailsPath);

        $submittedStatusId = $data->status_id ?? null;
        $targetStatusId = filter_var($submittedStatusId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($targetStatusId === false) {
            $this->setStatusFieldError($id, 'Sélectionnez un statut valide.', $submittedStatusId);
            $this->app->redirect($returnTo);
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
            $this->setStatusFieldError($id, 'Le statut sélectionné est introuvable. Choisissez une autre option.', $submittedStatusId);
            $this->app->redirect($returnTo);
            return;
        }

        $currentStatus = (new RendezVousStatutModel($this->db))->find((int) $appointment->rendez_vous_statut_id);
        $targetStatus = (new RendezVousStatutModel($this->db))->find((int) $targetStatusId);
        if (!$currentStatus->isHydrated() || !$targetStatus->isHydrated()) {
            $this->setStatusFieldError($id, 'Le statut sélectionné est introuvable. Choisissez une autre option.', $submittedStatusId);
            $this->app->redirect($returnTo);
            return;
        }

        $statutModel = new RendezVousStatutModel($this->db);
        if (!$statutModel->isTransitionAllowed((string) $currentStatus->libelle, (string) $targetStatus->libelle, $role)) {
            $this->setStatusFieldError($id, 'Cette transition n’est pas autorisée. Choisissez un statut proposé.', $submittedStatusId);
            $this->app->redirect($returnTo);
            return;
        }

        try {
            $this->db->transaction(function () use ($appointment, $currentStatus, $targetStatus, $id, $userId): void {
                $ancienStatutId = (int) $appointment->rendez_vous_statut_id;
                $appointment->rendez_vous_statut_id = (int) $targetStatus->id;
                $appointment->save();

                $history = new HistoriqueRendezVousModel($this->db);
                $history->rendez_vous_id = (int) $id;
                $history->date_heure = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
                $history->rendez_vous_statut_id = (int) $targetStatus->id;
                $history->ancien_rendez_vous_statut_id = $ancienStatutId;
                $history->utilisateur_id = $userId;
                $history->insert();
            });
        } catch (\Throwable $exception) {
            $this->setStatusFieldError($id, 'Le statut n’a pas pu être enregistré. Réessayez.', $submittedStatusId);
            $this->app->redirect($returnTo);
            return;
        }

        $this->setStatusMessage('Le statut du rendez-vous a été mis à jour.');
        $this->app->redirect($returnTo);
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
            $this->renderForm($date, $time, $serviceIds ?? [], ['service_ids' => 'Choisissez au moins un service valide.']);
            return;
        }

        $errors = [];
        $dateValue = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $dateParseErrors = DateTimeImmutable::getLastErrors();
        if ($dateValue === false || ($dateParseErrors !== false && ($dateParseErrors['warning_count'] > 0 || $dateParseErrors['error_count'] > 0)) || $dateValue->format('Y-m-d') !== $date) {
            $errors['date'] = 'Saisissez une date valide.';
        }
        if (preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time) !== 1) {
            $errors['heure'] = 'Saisissez une heure valide.';
        }
        $dateTime = $errors === [] ? DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . $time) : false;
        if ($dateTime === false && $errors === []) {
            $errors['date'] = 'Saisissez une date et une heure valides.';
        } elseif ($dateTime !== false && $dateTime <= new DateTimeImmutable('now', new DateTimeZone(date_default_timezone_get()))) {
            $errors['date'] = 'Le rendez-vous doit être fixé dans le futur.';
        }
        if ($errors !== []) {
            $this->renderForm($date, $time, $serviceIds, $errors);
            return;
        }
        if (!($dateTime instanceof DateTimeImmutable)) {
            $this->renderForm($date, $time, $serviceIds, ['date' => 'Saisissez une date et une heure valides.']);
            return;
        }

        $servicePrices = [];
        foreach ($serviceIds as $serviceId) {
            $service = (new ServiceModel($this->db))->findByIdWithCategory($serviceId);
            if (!$service) {
                $this->renderForm($date, $time, $serviceIds, ['service_ids' => 'Un des services sélectionnés n\'existe plus.']);
                return;
            }
            $servicePrices[$serviceId] = (float) $service->prix;
        }

        $status = (new RendezVousStatutModel($this->db))
            ->eq('libelle', 'Planifié')
            ->find();
        if (!$status->isHydrated()) {
            $this->renderForm($date, $time, $serviceIds, [], 'Le statut initial du rendez-vous est indisponible.');
            return;
        }

        try {
            $bookingTotal = (string) $this->db->transaction(function () use ($dateTime, $serviceIds, $servicePrices, $status): string {
                $rendezVous = new RendezVousModel($this->db);
                $rendezVous->client_id = (int) $this->sessionPerson->get('user_id');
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
            $this->renderForm($date, $time, $serviceIds, [], 'La réservation a échoué. Veuillez réessayer.');
            return;
        }

        $this->sessionPerson->set('booking_total', $bookingTotal);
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

    private function resolveSafeReturnTo(string $rawReturnTo, string $detailsPath): string
    {
        if ($rawReturnTo === $detailsPath) {
            return $detailsPath;
        }
        if ($rawReturnTo === '' || strpos($rawReturnTo, '/rendez-vous') !== 0) {
            return '/rendez-vous';
        }
        $parsed = parse_url($rawReturnTo);
        if (!is_array($parsed) || isset($parsed['scheme']) || isset($parsed['host'])) {
            return '/rendez-vous';
        }
        if (($parsed['path'] ?? '') !== '/rendez-vous') {
            return '/rendez-vous';
        }
        $query = isset($parsed['query']) && $parsed['query'] !== '' ? '?' . $parsed['query'] : '';

        return '/rendez-vous' . $query;
    }

    private function setStatusMessage(string $message): void
    {
        $this->sessionPerson->set('rdv_status_message', $message);
    }

    /** @param mixed $selectedStatusId */
    private function setStatusFieldError(string $appointmentId, string $message, $selectedStatusId): void
    {
        $errors = $this->sessionPerson->get('rdv_status_errors');
        $errors = is_array($errors) ? $errors : [];
        $errors[$appointmentId] = $message;
        $this->sessionPerson->set('rdv_status_errors', $errors);

        $values = $this->sessionPerson->get('rdv_status_values');
        $values = is_array($values) ? $values : [];
        $values[$appointmentId] = (is_string($selectedStatusId) || is_int($selectedStatusId))
            && ctype_digit((string) $selectedStatusId)
            ? (string) $selectedStatusId
            : '';
        $this->sessionPerson->set('rdv_status_values', $values);
    }

    /** @param array<int, int> $selectedServiceIds */
    private function renderForm(string $date,string $time,array $selectedServiceIds,array $errors = [],?string $formError = null,bool $created = false,?string $bookingTotal = null): void
    {
        $this->app->render('rdv/bookingRDV', [
            'services' => $this->services->findAllWithCategory(),
            'date' => $date,
            'heure' => $time,
            'selectedServiceIds' => array_map('strval', $selectedServiceIds),
            'csrfToken' => $this->getCsrfToken(),
            'errors' => $errors,
            'formError' => $formError,
            'created' => $created,
            'bookingTotal' => $bookingTotal,
            'sidebarRole' => 'client',
            'activeNav' => 'booking',
        ]);
    }

    private function getCsrfToken(): string
    {
        $token = $this->sessionPerson->get('csrf_token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->sessionPerson->set('csrf_token', $token);
        }

        return $token;
    }

    /** @param mixed $token */
    private function hasValidCsrfToken($token): bool
    {
        $savedToken = $this->sessionPerson->get('csrf_token');

        return is_string($token)
            && is_string($savedToken)
            && hash_equals($savedToken, $token);
    }
}
