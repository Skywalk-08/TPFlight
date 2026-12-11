<?php

declare(strict_types=1);

$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$formatMoney = static function (float $amount): string {
    return number_format($amount, 2, ',', ' ') . ' Ar';
};

$formatKpiMoney = static function (float $amount): string {
    $decimals = abs($amount - round($amount)) < 0.005 ? 0 : 2;
    return number_format($amount, $decimals, ',', ' ') . ' Ar';
};

$statusBadgeClass = static function (string $statusLabel): string {
    $map = [
        'Planifié' => 'status-badge status-badge--planned',
        'Confirmé' => 'status-badge status-badge--confirmed',
        'Terminé' => 'status-badge status-badge--completed',
        'Annulé' => 'status-badge status-badge--cancelled',
        'Absent' => 'status-badge status-badge--absent',
    ];
    return $map[$statusLabel] ?? 'status-badge';
};

$todayListUrl = '/rendez-vous?' . http_build_query([
    'date_from' => $today,
    'date_to' => $today,
]);
$periodListUrl = '/rendez-vous?' . http_build_query([
    'date_from' => $startDate,
    'date_to' => $endDate,
]);
$pendingListUrl = '/rendez-vous' . ($pendingStatusId !== null ? '?' . http_build_query(['status' => $pendingStatusId]) : '');
$revenueListUrl = '/rendez-vous?' . http_build_query(array_filter([
    'date_from' => $startDate,
    'date_to' => $endDate,
    'status' => $completedStatusId,
], static function ($value): bool {
    return $value !== null && $value !== '';
}));

$renderAnalyticsSection = static function () use (
    $escape,
    $formatMoney,
    $formatKpiMoney,
    $statusBadgeClass,
    $groupBy,
    $chartJson,
    $statusBreakdown,
    $appointmentsCount,
    $periodTotalAmount,
    $periodListUrl
): void {
    ?>
    <div class="dashboard-analytics-grid">
        <section class="dashboard-panel dashboard-chart-panel" aria-labelledby="chart-heading">
            <div class="panel-header">
                <div>
                    <h2 id="chart-heading">Évolution sur la période</h2>
                    <p class="panel-subtitle">
                        Regroupement <?= $groupBy === 'month' ? 'par mois' : 'par jour' ?> — montants et volumes synchronisés avec la liste.
                    </p>
                </div>
                <div class="chart-controls" role="group" aria-label="Indicateur du graphique">
                    <button type="button" class="chart-mode-btn is-active" data-chart-mode="revenue" aria-pressed="true">Chiffre d’affaires</button>
                    <button type="button" class="chart-mode-btn" data-chart-mode="appointments" aria-pressed="false">Rendez-vous</button>
                </div>
            </div>

            <div class="chart-stage">
                <div id="dashboardChart" class="dashboard-chart-canvas" data-chart="<?= $escape($chartJson) ?>">
                    <noscript>
                        <p class="muted">Activez JavaScript pour afficher le graphique interactif d’évolution.</p>
                    </noscript>
                </div>
                <div id="dashboardChartTooltip" class="chart-tooltip" aria-live="polite" hidden></div>
            </div>

            <div class="chart-legend" aria-label="Légende du graphique">
                <div class="legend-group" data-legend-mode="revenue">
                    <span class="legend-item"><span class="legend-swatch legend-swatch--primary" aria-hidden="true"></span>CA réalisé (Terminé)</span>
                    <span class="legend-item"><span class="legend-swatch legend-swatch--soft" aria-hidden="true"></span>CA prévu (Confirmé / Planifié)</span>
                </div>
                <div class="legend-group" data-legend-mode="appointments" hidden>
                    <span class="legend-item"><span class="legend-swatch legend-swatch--primary" aria-hidden="true"></span>Rendez-vous actifs</span>
                    <span class="legend-item"><span class="legend-swatch legend-swatch--muted" aria-hidden="true"></span>Annulés / Absents</span>
                </div>
            </div>
        </section>

        <section class="dashboard-panel dashboard-status-panel" aria-labelledby="status-heading">
            <div class="panel-header">
                <div>
                    <h2 id="status-heading">Répartition par statut</h2>
                    <p class="panel-subtitle">Totaux identiques aux filtres de la liste des rendez-vous.</p>
                </div>
                <a class="panel-link" href="<?= $escape($periodListUrl) ?>">Voir la liste</a>
            </div>

            <ul class="status-breakdown-list">
                <?php foreach ($statusBreakdown as $item): ?>
                    <li class="status-breakdown-item">
                        <div class="status-breakdown-top">
                            <a href="<?= $escape($item['url']) ?>" class="status-breakdown-label">
                                <span class="<?= $escape($statusBadgeClass((string) $item['status'])) ?>"><?= $escape($item['status']) ?></span>
                            </a>
                            <span class="status-breakdown-metrics">
                                <strong><?= (int) $item['count'] ?></strong> RDV
                                · <?= $escape($formatKpiMoney((float) $item['total'])) ?>
                            </span>
                        </div>
                        <div class="status-progress-track" aria-hidden="true">
                            <div class="status-progress-fill" style="width: <?= $escape((string) min(100, max(0, (float) $item['share']))) ?>%"></div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="panel-footer-total">
                <span>Total période</span>
                <strong><?= (int) $appointmentsCount ?> RDV · <?= $escape($formatMoney((float) $periodTotalAmount)) ?></strong>
            </div>
        </section>
    </div>
    <?php
};

$renderOpsSection = static function () use (
    $escape,
    $formatMoney,
    $statusBadgeClass,
    $todaysAppointments,
    $todaysTotalAmount,
    $todayListUrl,
    $pendingAppointments,
    $pendingTotalAmount,
    $pendingListUrl
): void {
    ?>
    <div class="dashboard-ops-grid">
        <section class="dashboard-panel" aria-labelledby="today-heading">
            <div class="panel-header">
                <div>
                    <h2 id="today-heading">Rendez-vous du jour (<?= count($todaysAppointments) ?>)</h2>
                    <p class="panel-subtitle">Total du jour : <?= $escape($formatMoney((float) $todaysTotalAmount)) ?></p>
                </div>
                <a class="panel-link" href="<?= $escape($todayListUrl) ?>">Ouvrir la liste</a>
            </div>

            <?php if (empty($todaysAppointments)): ?>
                <p class="dashboard-empty">Aucun rendez-vous prévu aujourd’hui. Consultez la liste complète pour voir les prochains créneaux.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table>
                        <caption class="sr-only">Rendez-vous prévus aujourd’hui</caption>
                        <thead>
                            <tr>
                                <th scope="col">Heure</th>
                                <th scope="col">Client</th>
                                <th scope="col">Services</th>
                                <th scope="col">Statut</th>
                                <th scope="col">Total</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($todaysAppointments as $appt): ?>
                                <?php $clientName = trim((string) ($appt['prenom'] ?? '') . ' ' . (string) ($appt['nom'] ?? '')); ?>
                                <tr>
                                    <td><strong><?= $escape(substr((string) $appt['date_heure'], 11, 5)) ?></strong></td>
                                    <td><?= $escape($clientName !== '' ? $clientName : 'Client indisponible') ?></td>
                                    <td><?= $escape((string) ($appt['services_label'] ?? '—')) ?></td>
                                    <td><span class="<?= $escape($statusBadgeClass((string) ($appt['statut'] ?? ''))) ?>"><?= $escape((string) ($appt['statut'] ?? '—')) ?></span></td>
                                    <td><?= $escape($formatMoney((float) ($appt['total'] ?? 0))) ?></td>
                                    <td><a href="/rendez-vous/<?= (int) $appt['id'] ?>">Détail</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="dashboard-panel" aria-labelledby="pending-heading">
            <div class="panel-header">
                <div>
                    <h2 id="pending-heading">Rendez-vous en attente (<?= count($pendingAppointments) ?>)</h2>
                    <p class="panel-subtitle">Demandes au statut « Planifié » — Total : <?= $escape($formatMoney((float) $pendingTotalAmount)) ?></p>
                </div>
                <a class="panel-link" href="<?= $escape($pendingListUrl) ?>">Tout traiter</a>
            </div>

            <?php if (empty($pendingAppointments)): ?>
                <p class="dashboard-empty">Aucun rendez-vous en attente de confirmation. Toutes les demandes ont été traitées.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table>
                        <caption class="sr-only">Rendez-vous en attente au statut Planifié</caption>
                        <thead>
                            <tr>
                                <th scope="col">Date</th>
                                <th scope="col">Client</th>
                                <th scope="col">Services</th>
                                <th scope="col">Total</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pendingAppointments as $appt): ?>
                                <?php $clientName = trim((string) ($appt['prenom'] ?? '') . ' ' . (string) ($appt['nom'] ?? '')); ?>
                                <tr>
                                    <td><?= $escape(substr((string) $appt['date_heure'], 0, 16)) ?></td>
                                    <td><?= $escape($clientName !== '' ? $clientName : 'Client indisponible') ?></td>
                                    <td><?= $escape((string) ($appt['services_label'] ?? '—')) ?></td>
                                    <td><?= $escape($formatMoney((float) ($appt['total'] ?? 0))) ?></td>
                                    <td><a href="/rendez-vous/<?= (int) $appt['id'] ?>">Gérer</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>
    <?php
};
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="stylesheet" href="/css/app.css">
    <title><?= $escape($roleMeta['title']) ?></title>
</head>
<body class="app-page">
<div class="app-layout">
    <?php require __DIR__ . '/../partials/sidebar.php'; ?>
    <div class="app-main">
        <header class="app-topbar">
            <span>Tableau de bord</span>
            <span class="topbar-caption"><?= $escape($roleMeta['caption']) ?></span>
        </header>

        <main class="page-content dashboard-page">
            <header class="dashboard-header">
                <div class="dashboard-title-block">
                    <p class="eyebrow"><?= $escape($roleMeta['eyebrow']) ?></p>
                    <h1><?= $escape($roleMeta['heading']) ?></h1>
                    <p class="dashboard-subtitle"><?= $escape($roleMeta['subtitle']) ?></p>
                </div>
                <div class="dashboard-actions">
                    <a class="button-link" href="<?= $escape($roleMeta['primaryAction']['href']) ?>">
                        <?= $escape($roleMeta['primaryAction']['label']) ?>
                    </a>
                    <a class="button-link button-secondary" href="<?= $escape($roleMeta['secondaryAction']['href']) ?>">
                        <?= $escape($roleMeta['secondaryAction']['label']) ?>
                    </a>
                </div>
            </header>

            <section class="dashboard-period-bar" aria-label="Choix de la période">
                <div class="period-bar-head">
                    <div class="period-presets" role="navigation" aria-label="Périodes rapides">
                        <?php foreach ($presets as $preset): ?>
                            <a href="<?= $escape($preset['href']) ?>"
                               class="period-pill <?= !empty($preset['active']) ? 'is-active' : '' ?>"
                               <?= !empty($preset['active']) ? 'aria-current="page"' : '' ?>>
                                <?= $escape($preset['label']) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <span class="period-active-label">Période : <strong><?= $escape($periodLabel) ?></strong></span>
                </div>

                <form method="get" action="<?= $escape($dashboardUrl) ?>" class="dashboard-period-form">
                    <div class="period-field">
                        <label for="start_date">Du</label>
                        <input type="date" id="start_date" name="start_date" value="<?= $escape($startDate) ?>" required>
                    </div>
                    <div class="period-field">
                        <label for="end_date">Au</label>
                        <input type="date" id="end_date" name="end_date" value="<?= $escape($endDate) ?>" required>
                    </div>
                    <div class="period-form-actions">
                        <button type="submit">Appliquer</button>
                        <a class="period-reset-link" href="<?= $escape($dashboardUrl) ?>">Ce mois</a>
                    </div>
                </form>
            </section>

            <section class="kpi-grid" aria-label="Indicateurs clés">
                <article class="kpi-card">
                    <span class="kpi-label">Rendez-vous du jour</span>
                    <strong class="kpi-value"><?= count($todaysAppointments) ?></strong>
                    <p class="kpi-detail">
                        <?= $escape($formatKpiMoney((float) $todaysTotalAmount)) ?> prévus aujourd’hui
                    </p>
                    <a class="kpi-link" href="<?= $escape($todayListUrl) ?>">Voir la liste du jour →</a>
                </article>

                <article class="kpi-card">
                    <span class="kpi-label">Rendez-vous en attente</span>
                    <strong class="kpi-value"><?= count($pendingAppointments) ?></strong>
                    <p class="kpi-detail">
                        Statut « Planifié » · <?= $escape($formatKpiMoney((float) $pendingTotalAmount)) ?>
                    </p>
                    <a class="kpi-link" href="<?= $escape($pendingListUrl) ?>">Voir les demandes →</a>
                </article>

                <article class="kpi-card kpi-card--accent">
                    <span class="kpi-label">Chiffre d’affaires réalisé</span>
                    <strong class="kpi-value"><?= $escape($formatKpiMoney((float) $revenue)) ?></strong>
                    <p class="kpi-detail">
                        Rendez-vous « Terminé » · Prévu : <?= $escape($formatKpiMoney((float) ($confirmedRevenue + $plannedRevenue))) ?>
                    </p>
                    <a class="kpi-link" href="<?= $escape($revenueListUrl) ?>">Voir les RDV terminés →</a>
                </article>

                <article class="kpi-card">
                    <span class="kpi-label">Rendez-vous sur la période</span>
                    <strong class="kpi-value"><?= (int) $appointmentsCount ?></strong>
                    <p class="kpi-detail">
                        Volume total : <?= $escape($formatKpiMoney((float) $periodTotalAmount)) ?>
                    </p>
                    <a class="kpi-link" href="<?= $escape($periodListUrl) ?>">Voir la liste filtrée →</a>
                </article>
            </section>

            <section class="dashboard-meta-strip" aria-label="Ressources du cabinet">
                <a class="meta-chip" href="/clients">
                    <span class="meta-chip-label">Clients actifs</span>
                    <strong class="meta-chip-value"><?= (int) $totalClients ?></strong>
                </a>
                <a class="meta-chip" href="/services">
                    <span class="meta-chip-label">Services au catalogue</span>
                    <strong class="meta-chip-value"><?= (int) $totalServices ?></strong>
                </a>
                <div class="meta-chip">
                    <span class="meta-chip-label">CA actif (hors annulés / absents)</span>
                    <strong class="meta-chip-value"><?= $escape($formatKpiMoney((float) $activeRevenue)) ?></strong>
                </div>
            </section>

            <?php if (!empty($roleMeta['opsFirst'])): ?>
                <?php $renderOpsSection(); ?>
                <?php $renderAnalyticsSection(); ?>
            <?php else: ?>
                <?php $renderAnalyticsSection(); ?>
                <?php $renderOpsSection(); ?>
            <?php endif; ?>

            <div class="dashboard-details-grid">
                <section class="dashboard-panel" aria-labelledby="period-list-heading">
                    <div class="panel-header">
                        <div>
                            <h2 id="period-list-heading">Rendez-vous de la période (<?= (int) $appointmentsCount ?>)</h2>
                            <p class="panel-subtitle">Mêmes lignes et mêmes montants que la liste des rendez-vous filtrée sur cette période.</p>
                        </div>
                        <a class="panel-link" href="<?= $escape($periodListUrl) ?>">Ouvrir dans Rendez-vous</a>
                    </div>

                    <?php if (empty($periodAppointments)): ?>
                        <p class="dashboard-empty">Aucun rendez-vous enregistré sur cette période. Sélectionnez une autre période ou réinitialisez sur le mois en cours.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table>
                                <caption class="sr-only">Liste des rendez-vous de la période sélectionnée</caption>
                                <thead>
                                    <tr>
                                        <th scope="col">Réf.</th>
                                        <th scope="col">Date et heure</th>
                                        <th scope="col">Client</th>
                                        <th scope="col">Services</th>
                                        <th scope="col">Statut</th>
                                        <th scope="col">Total</th>
                                        <th scope="col">Détail</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($periodAppointments as $appt): ?>
                                        <?php $clientName = trim((string) ($appt['prenom'] ?? '') . ' ' . (string) ($appt['nom'] ?? '')); ?>
                                        <tr>
                                            <th scope="row">#<?= (int) $appt['id'] ?></th>
                                            <td><?= $escape((string) $appt['date_heure']) ?></td>
                                            <td>
                                                <?= $escape($clientName !== '' ? $clientName : 'Client indisponible') ?>
                                                <?php if (!empty($appt['email'])): ?>
                                                    <br><span class="muted"><?= $escape((string) $appt['email']) ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= $escape((string) ($appt['services_label'] ?? '—')) ?></td>
                                            <td><span class="<?= $escape($statusBadgeClass((string) ($appt['statut'] ?? ''))) ?>"><?= $escape((string) ($appt['statut'] ?? '—')) ?></span></td>
                                            <td><?= $escape($formatMoney((float) ($appt['total'] ?? 0))) ?></td>
                                            <td><a href="/rendez-vous/<?= (int) $appt['id'] ?>">Voir</a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th scope="row" colspan="5">Total de la période (<?= (int) $appointmentsCount ?> rendez-vous)</th>
                                        <td colspan="2"><strong><?= $escape($formatMoney((float) $periodTotalAmount)) ?></strong></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>

                <section class="dashboard-panel" aria-labelledby="top-services-heading">
                    <div class="panel-header">
                        <div>
                            <h2 id="top-services-heading">Services les plus demandés</h2>
                            <p class="panel-subtitle">Prestations actives (hors annulés et absents) sur la période.</p>
                        </div>
                        <a class="panel-link" href="/services">Catalogue</a>
                    </div>

                    <?php if (empty($topServices)): ?>
                        <p class="dashboard-empty">Aucun service facturé sur cette période.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table>
                                <caption class="sr-only">Services dentaires les plus demandés sur la période</caption>
                                <thead>
                                    <tr>
                                        <th scope="col">Service</th>
                                        <th scope="col">Catégorie</th>
                                        <th scope="col">Demandes</th>
                                        <th scope="col">Montant</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($topServices as $service): ?>
                                        <tr>
                                            <td><a href="/services/<?= (int) $service['id'] ?>"><?= $escape((string) $service['libelle']) ?></a></td>
                                            <td><?= $escape((string) ($service['categorie'] ?? '—')) ?></td>
                                            <td><?= (int) $service['occurrences'] ?></td>
                                            <td><?= $escape($formatMoney((float) ($service['total_amount'] ?? 0))) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>
            </div>
        </main>
    </div>
</div>
<script src="/js/dashboard-chart.js" defer></script>
<script src="/js/form-submit.js" defer></script>
</body>
</html>
