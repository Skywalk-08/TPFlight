<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\DashboardModel;
use DateTimeImmutable;
use flight\Engine;
use flight\Session;

class DashboardController
{
    /** @var Engine<object> */
    private Engine $app;
    private Session $sessionPerson;
    private DashboardModel $dashboard;

    /**
     * @param Engine<object> $app
     */
    public function __construct(Engine $app, Session $session, DashboardModel $dashboard)
    {
        $this->app = $app;
        $this->sessionPerson = $session;
        $this->dashboard = $dashboard;
    }

    public function admin(): void
    {
        $this->renderDashboard('admin', 'dashboard/dashboard');
    }

    public function secretaire(): void
    {
        $this->renderDashboard('secretaire', 'dashboard/dashboard');
    }

    public function praticien(): void
    {
        $this->renderDashboard('praticien', 'dashboard/dashboard');
    }

    private function renderDashboard(string $role, string $view): void
    {
        if (empty($this->sessionPerson->get('user_id'))) {
            $this->app->redirect('/auth/login');
            return;
        }

        if ($this->sessionPerson->get('user_role') !== $role) {
            $this->app->halt(403, 'Accès interdit.', false);
            return;
        }

        $today = date('Y-m-d');
        $todayObj = new DateTimeImmutable($today);
        $query = $this->app->request()->query;
        $requestedPreset = trim((string) ($query->preset ?? ''));
        $rawStart = trim((string) ($query->start_date ?? ''));
        $rawEnd = trim((string) ($query->end_date ?? ''));

        $presets = $this->buildPresets($todayObj, $role);
        [$startDate, $endDate, $activePreset] = $this->resolveDateRange(
            $requestedPreset,
            $rawStart,
            $rawEnd,
            $presets,
            $todayObj
        );

        foreach ($presets as &$preset) {
            $preset['active'] = $preset['key'] === $activePreset;
        }
        unset($preset);

        $periodAppointments = $this->dashboard->getAppointmentsByDateRange($startDate, $endDate);
        $todaysAppointments = $this->dashboard->getTodaysAppointments($today);
        $pendingAppointments = $this->dashboard->getPendingAppointments();
        $rawStatusBreakdown = $this->dashboard->getStatusBreakdown($startDate, $endDate);
        $topServices = $this->dashboard->getTopServicesByDateRange($startDate, $endDate, 6);
        $totalClients = $this->dashboard->getTotalClients();
        $totalServices = $this->dashboard->getTotalServices();

        $pendingStatusId = $this->dashboard->getStatusIdByLabel('Planifié');
        $confirmedStatusId = $this->dashboard->getStatusIdByLabel('Confirmé');
        $completedStatusId = $this->dashboard->getStatusIdByLabel('Terminé');

        $appointmentsCount = count($periodAppointments);
        $periodTotalAmount = $this->sumAppointmentTotals($periodAppointments);
        $todaysTotalAmount = $this->sumAppointmentTotals($todaysAppointments);
        $pendingTotalAmount = $this->sumAppointmentTotals($pendingAppointments);

        $realizedRevenue = 0.0;
        $confirmedRevenue = 0.0;
        $plannedRevenue = 0.0;
        $statusBreakdown = [];

        foreach ($rawStatusBreakdown as $row) {
            $statusLabel = (string) ($row['status'] ?? '');
            $count = (int) ($row['count'] ?? 0);
            $total = (float) ($row['total'] ?? 0);
            $statusId = (int) ($row['id'] ?? 0);

            if ($statusLabel === 'Terminé') {
                $realizedRevenue = $total;
            } elseif ($statusLabel === 'Confirmé') {
                $confirmedRevenue = $total;
            } elseif ($statusLabel === 'Planifié') {
                $plannedRevenue = $total;
            }

            $statusBreakdown[] = [
                'id' => $statusId,
                'status' => $statusLabel,
                'count' => $count,
                'total' => $total,
                'share' => $appointmentsCount > 0 ? round(($count / $appointmentsCount) * 100, 1) : 0.0,
                'url' => '/rendez-vous?' . http_build_query([
                    'date_from' => $startDate,
                    'date_to' => $endDate,
                    'status' => $statusId,
                ]),
            ];
        }

        $activeRevenue = $realizedRevenue + $confirmedRevenue + $plannedRevenue;

        $startObj = new DateTimeImmutable($startDate);
        $endObj = new DateTimeImmutable($endDate);
        $daysSpan = (int) $startObj->diff($endObj)->days + 1;
        $groupBy = $daysSpan > 45 ? 'month' : 'day';
        $chartSeries = $this->buildChartSeries($startObj, $endObj, $groupBy);

        $chartPayload = [
            'groupBy' => $groupBy,
            'points' => $chartSeries,
        ];

        $this->app->render($view, [
            'role' => $role,
            'roleMeta' => $this->roleMeta($role),
            'dashboardUrl' => '/' . $role . '/dashboard',
            'today' => $today,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'periodLabel' => $startObj->format('d/m/Y') . ' – ' . $endObj->format('d/m/Y'),
            'presets' => $presets,
            'todaysAppointments' => $todaysAppointments,
            'todaysTotalAmount' => $todaysTotalAmount,
            'pendingAppointments' => $pendingAppointments,
            'pendingTotalAmount' => $pendingTotalAmount,
            'periodAppointments' => $periodAppointments,
            'appointmentsCount' => $appointmentsCount,
            'periodTotalAmount' => $periodTotalAmount,
            'revenue' => $realizedRevenue,
            'confirmedRevenue' => $confirmedRevenue,
            'plannedRevenue' => $plannedRevenue,
            'activeRevenue' => $activeRevenue,
            'statusBreakdown' => $statusBreakdown,
            'topServices' => $topServices,
            'totalClients' => $totalClients,
            'totalServices' => $totalServices,
            'pendingStatusId' => $pendingStatusId,
            'confirmedStatusId' => $confirmedStatusId,
            'completedStatusId' => $completedStatusId,
            'groupBy' => $groupBy,
            'chartSeries' => $chartSeries,
            'chartJson' => json_encode($chartPayload, JSON_UNESCAPED_UNICODE) ?: '{}',
            'sidebarRole' => $role,
            'activeNav' => 'dashboard',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function roleMeta(string $role): array
    {
        $meta = [
            'admin' => [
                'title' => 'Tableau de bord — Administrateur',
                'caption' => 'Espace administrateur',
                'eyebrow' => 'Espace administrateur',
                'heading' => 'Pilotage du cabinet',
                'subtitle' => 'Vue d’ensemble de l’activité, du chiffre d’affaires et des rendez-vous.',
                'primaryAction' => ['label' => 'Gérer les rendez-vous', 'href' => '/rendez-vous'],
                'secondaryAction' => ['label' => 'Ajouter un service', 'href' => '/services/new'],
                'opsFirst' => false,
            ],
            'secretaire' => [
                'title' => 'Tableau de bord — Secrétaire',
                'caption' => 'Espace secrétaire',
                'eyebrow' => 'Espace secrétaire',
                'heading' => 'Accueil et planification',
                'subtitle' => 'Suivez les rendez-vous du jour, les demandes en attente et l’activité du cabinet.',
                'primaryAction' => ['label' => 'Traiter les rendez-vous', 'href' => '/rendez-vous'],
                'secondaryAction' => ['label' => 'Consulter les clients', 'href' => '/clients'],
                'opsFirst' => true,
            ],
            'praticien' => [
                'title' => 'Tableau de bord — Praticien',
                'caption' => 'Espace praticien',
                'eyebrow' => 'Espace praticien',
                'heading' => 'Activité et soins',
                'subtitle' => 'Consultez votre planning du jour, les soins demandés et l’évolution de l’activité.',
                'primaryAction' => ['label' => 'Voir les rendez-vous', 'href' => '/rendez-vous'],
                'secondaryAction' => ['label' => 'Catalogue des soins', 'href' => '/services'],
                'opsFirst' => false,
            ],
        ];

        return $meta[$role];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildPresets(DateTimeImmutable $todayObj, string $role): array
    {
        $basePath = '/' . $role . '/dashboard';
        $monthStart = $todayObj->modify('first day of this month');
        $monthEnd = $todayObj->modify('last day of this month');
        $lastMonthStart = $todayObj->modify('first day of last month');
        $lastMonthEnd = $todayObj->modify('last day of last month');
        $yearStart = new DateTimeImmutable($todayObj->format('Y') . '-01-01');
        $yearEnd = new DateTimeImmutable($todayObj->format('Y') . '-12-31');
        $sevenDaysStart = $todayObj->modify('-6 days');

        $definitions = [
            ['key' => 'today', 'label' => 'Aujourd’hui', 'start' => $todayObj->format('Y-m-d'), 'end' => $todayObj->format('Y-m-d')],
            ['key' => '7d', 'label' => '7 derniers jours', 'start' => $sevenDaysStart->format('Y-m-d'), 'end' => $todayObj->format('Y-m-d')],
            ['key' => 'month', 'label' => 'Ce mois', 'start' => $monthStart->format('Y-m-d'), 'end' => $monthEnd->format('Y-m-d')],
            ['key' => 'last_month', 'label' => 'Mois dernier', 'start' => $lastMonthStart->format('Y-m-d'), 'end' => $lastMonthEnd->format('Y-m-d')],
            ['key' => 'year', 'label' => 'Cette année', 'start' => $yearStart->format('Y-m-d'), 'end' => $yearEnd->format('Y-m-d')],
        ];

        $presets = [];
        foreach ($definitions as $item) {
            $presets[] = [
                'key' => $item['key'],
                'label' => $item['label'],
                'start_date' => $item['start'],
                'end_date' => $item['end'],
                'href' => $basePath . '?' . http_build_query([
                    'preset' => $item['key'],
                    'start_date' => $item['start'],
                    'end_date' => $item['end'],
                ]),
                'active' => false,
            ];
        }

        return $presets;
    }

    /**
     * @param array<int, array<string, mixed>> $presets
     * @return array{string, string, string}
     */
    private function resolveDateRange(
        string $requestedPreset,
        string $rawStart,
        string $rawEnd,
        array $presets,
        DateTimeImmutable $todayObj
    ): array {
        $defaultStart = $todayObj->modify('first day of this month')->format('Y-m-d');
        $defaultEnd = $todayObj->modify('last day of this month')->format('Y-m-d');

        $validStart = $this->parseValidDate($rawStart);
        $validEnd = $this->parseValidDate($rawEnd);

        if ($validStart !== null && $validEnd !== null) {
            if ($validStart > $validEnd) {
                [$validStart, $validEnd] = [$validEnd, $validStart];
            }
            $matchedPreset = '';
            foreach ($presets as $preset) {
                if ($preset['start_date'] === $validStart && $preset['end_date'] === $validEnd) {
                    $matchedPreset = (string) $preset['key'];
                    break;
                }
            }
            return [$validStart, $validEnd, $matchedPreset];
        }

        foreach ($presets as $preset) {
            if ($preset['key'] === $requestedPreset) {
                return [(string) $preset['start_date'], (string) $preset['end_date'], (string) $preset['key']];
            }
        }

        return [$defaultStart, $defaultEnd, 'month'];
    }

    private function parseValidDate(string $value): ?string
    {
        if ($value === '') {
            return null;
        }
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();
        if ($parsed === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return null;
        }

        return $parsed->format('Y-m-d') === $value ? $value : null;
    }

    /**
     * @param array<int, array<string, mixed>> $appointments
     */
    private function sumAppointmentTotals(array $appointments): float
    {
        $sum = 0.0;
        foreach ($appointments as $appointment) {
            $sum += (float) ($appointment['total'] ?? 0);
        }

        return $sum;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildChartSeries(DateTimeImmutable $startObj, DateTimeImmutable $endObj, string $groupBy): array
    {
        $rawRows = $this->dashboard->getEvolutionSeries(
            $startObj->format('Y-m-d'),
            $endObj->format('Y-m-d'),
            $groupBy
        );

        $byBucket = [];
        foreach ($rawRows as $row) {
            $bucket = (string) ($row['bucket'] ?? '');
            if ($bucket !== '') {
                $byBucket[$bucket] = $row;
            }
        }

        $monthNames = [
            '01' => 'Jan',
            '02' => 'Fév',
            '03' => 'Mar',
            '04' => 'Avr',
            '05' => 'Mai',
            '06' => 'Juin',
            '07' => 'Juil',
            '08' => 'Août',
            '09' => 'Sep',
            '10' => 'Oct',
            '11' => 'Nov',
            '12' => 'Déc',
        ];

        $series = [];
        if ($groupBy === 'month') {
            $cursor = $startObj->modify('first day of this month');
            $limitDate = $endObj->modify('first day of this month');
            $maxSteps = 120;
            $steps = 0;

            while ($cursor <= $limitDate && $steps < $maxSteps) {
                $bucket = $cursor->format('Y-m');
                $monthKey = $cursor->format('m');
                $shortLabel = ($monthNames[$monthKey] ?? $monthKey) . ' ' . $cursor->format('y');
                $fullLabel = ($monthNames[$monthKey] ?? $monthKey) . ' ' . $cursor->format('Y');
                $row = $byBucket[$bucket] ?? null;

                $series[] = [
                    'bucket' => $bucket,
                    'label' => $shortLabel,
                    'fullLabel' => $fullLabel,
                    'revenueRealized' => $row !== null ? (float) ($row['revenue_realized'] ?? 0) : 0.0,
                    'revenuePlanned' => $row !== null ? (float) ($row['revenue_planned'] ?? 0) : 0.0,
                    'appointmentsCount' => $row !== null ? (int) ($row['total_count'] ?? 0) : 0,
                    'activeCount' => $row !== null ? (int) ($row['active_count'] ?? 0) : 0,
                ];

                $cursor = $cursor->modify('+1 month');
                $steps++;
            }

            return $series;
        }

        $cursor = $startObj;
        $maxSteps = 60;
        $steps = 0;

        while ($cursor <= $endObj && $steps < $maxSteps) {
            $bucket = $cursor->format('Y-m-d');
            $row = $byBucket[$bucket] ?? null;

            $series[] = [
                'bucket' => $bucket,
                'label' => $cursor->format('d/m'),
                'fullLabel' => $cursor->format('d/m/Y'),
                'revenueRealized' => $row !== null ? (float) ($row['revenue_realized'] ?? 0) : 0.0,
                'revenuePlanned' => $row !== null ? (float) ($row['revenue_planned'] ?? 0) : 0.0,
                'appointmentsCount' => $row !== null ? (int) ($row['total_count'] ?? 0) : 0,
                'activeCount' => $row !== null ? (int) ($row['active_count'] ?? 0) : 0,
            ];

            $cursor = $cursor->modify('+1 day');
            $steps++;
        }

        return $series;
    }
}
