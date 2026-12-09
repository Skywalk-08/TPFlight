<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\RendezVousDetailsModel;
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
