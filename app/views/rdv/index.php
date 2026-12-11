<?php

declare(strict_types=1);

$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$sortUrl = static function (string $column) use ($sort, $direction, $statusFilter, $dateFrom, $dateTo, $timeFrom, $timeTo, $serviceFilter, $minTotal, $maxTotal, $search): string {
    $nextDirection = $sort === $column && $direction === 'asc' ? 'desc' : 'asc';
    return '?' . http_build_query([
        'sort' => $column,
        'direction' => $nextDirection,
        'status' => $statusFilter,
        'date_from' => $dateFrom,
        'date_to' => $dateTo,
        'time_from' => $timeFrom,
        'time_to' => $timeTo,
        'service_id' => $serviceFilter,
        'min_total' => $minTotal,
        'max_total' => $maxTotal,
        'q' => $search,
    ]);
};
$sortLabel = static function (string $column, string $label) use ($sort, $direction): string {
    return $label . ($sort === $column ? ($direction === 'asc' ? ' ↑' : ' ↓') : '');
};
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="stylesheet" href="/css/app.css">
    <title><?= !empty($isClient) ? 'Mes rendez-vous' : 'Gestion des rendez-vous' ?></title>
</head>
<body class="app-page">
<div class="app-layout">
    <?php require __DIR__ . '/../partials/sidebar.php'; ?>
    <div class="app-main">
<header class="app-topbar"><span><?= !empty($isClient) ? 'Mes rendez-vous' : 'Gestion des rendez-vous' ?></span><span class="topbar-caption">Cabinet dentaire</span></header>
<main class="page-content">
    <h1><?= !empty($isClient) ? 'Mes rendez-vous' : 'Gestion des rendez-vous' ?></h1>

    <?php if (isset($message) && is_string($message) && $message !== ''): ?>
        <p role="status"><?= $escape($message) ?></p>
    <?php endif; ?>

    <?php if (!empty($isClient)): ?>
        <p><a href="/rendez-vous/booking">Demander un rendez-vous</a></p>
    <?php endif; ?>

    <form method="get" action="/rendez-vous">
        <input type="hidden" name="sort" value="<?= $escape($sort) ?>">
        <input type="hidden" name="direction" value="<?= $escape($direction) ?>">
        <label for="search">Rechercher un rendez-vous</label>
        <input type="search" id="search" name="q" value="<?= $escape($search) ?>" placeholder="Client, service, statut, numéro…">
        <label for="date_from">Date minimum</label>
        <input type="date" id="date_from" name="date_from" value="<?= $escape($dateFrom) ?>">
        <label for="date_to">Date maximum</label>
        <input type="date" id="date_to" name="date_to" value="<?= $escape($dateTo) ?>">
        <label for="time_from">Heure minimum</label>
        <input type="time" id="time_from" name="time_from" value="<?= $escape($timeFrom) ?>">
        <label for="time_to">Heure maximum</label>
        <input type="time" id="time_to" name="time_to" value="<?= $escape($timeTo) ?>">
        <label for="service_id">Service</label>
        <select id="service_id" name="service_id">
            <option value="">Tous les services</option>
            <?php foreach ($serviceOptions as $serviceOption): ?>
                <option value="<?= $escape($serviceOption->id) ?>" <?= $serviceFilter === (int) $serviceOption->id ? 'selected' : '' ?>><?= $escape($serviceOption->libelle) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="min_total">Total minimum (Ar)</label>
        <input type="number" id="min_total" name="min_total" min="0" step="0.01" value="<?= $minTotal === null ? '' : $escape($minTotal) ?>">
        <label for="max_total">Total maximum (Ar)</label>
        <input type="number" id="max_total" name="max_total" min="0" step="0.01" value="<?= $maxTotal === null ? '' : $escape($maxTotal) ?>">
        <label for="status">Statut</label>
        <select id="status" name="status">
            <option value="">Tous les statuts</option>
            <?php foreach ($statuses as $status): ?>
                <option value="<?= $escape($status['id']) ?>" <?= $statusFilter === $status['id'] ? 'selected' : '' ?>><?= $escape($status['libelle']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Filtrer</button>
        <a href="/rendez-vous">Effacer les filtres</a>
    </form>
    <script>
        const searchInput = document.getElementById('search');
        let searchDelay;
        searchInput.addEventListener('input', () => {
            clearTimeout(searchDelay);
            searchDelay = setTimeout(() => searchInput.form.requestSubmit(), 400);
        });
    </script>

    <?php if (empty($appointments)): ?>
        <?php $hasAppointmentCriteria = $search !== '' || $statusFilter !== null || $dateFrom !== '' || $dateTo !== '' || $timeFrom !== '' || $timeTo !== '' || $serviceFilter !== null || $minTotal !== null || $maxTotal !== null; ?>
        <div class="empty-state">
            <p class="empty-state-title"><?= $hasAppointmentCriteria ? 'Aucun rendez-vous ne correspond à la recherche et aux filtres.' : 'Aucun rendez-vous à afficher.' ?></p>
            <p class="empty-state-hint">
                <?= $hasAppointmentCriteria
                    ? 'Modifiez les dates, le statut ou le texte recherché, ou réinitialisez les filtres.'
                    : (!empty($isClient) ? 'Vous n’avez pas encore de rendez-vous enregistré. Planifiez votre prochaine consultation en quelques clics.' : 'Les rendez-vous demandés par les clients apparaîtront ici dès leur création.') ?>
            </p>
            <?php if ($hasAppointmentCriteria): ?>
                <p class="empty-state-action"><a class="button-link" href="/rendez-vous">Effacer les filtres</a></p>
            <?php elseif (!empty($isClient)): ?>
                <p class="empty-state-action"><a class="button-link" href="/rendez-vous/booking">Demander un rendez-vous</a></p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="appointments-table">
                <caption class="sr-only"><?= !empty($isClient) ? 'Liste de mes rendez-vous' : 'Liste des rendez-vous du cabinet' ?></caption>
                <thead>
                    <tr>
                        <th scope="col"><a href="<?= $escape($sortUrl('id')) ?>"><?= $escape($sortLabel('id', 'Rendez-vous')) ?></a></th>
                        <th scope="col"><a href="<?= $escape($sortUrl('date_heure')) ?>"><?= $escape($sortLabel('date_heure', 'Date et heure')) ?></a></th>
                        <?php if (empty($isClient)): ?><th scope="col"><a href="<?= $escape($sortUrl('client')) ?>"><?= $escape($sortLabel('client', 'Client')) ?></a></th><?php endif; ?>
                        <th scope="col"><a href="<?= $escape($sortUrl('services')) ?>"><?= $escape($sortLabel('services', 'Services')) ?></a></th>
                        <th scope="col"><a href="<?= $escape($sortUrl('total')) ?>"><?= $escape($sortLabel('total', 'Total')) ?></a></th>
                        <th scope="col"><a href="<?= $escape($sortUrl('statut')) ?>"><?= $escape($sortLabel('statut', 'Statut')) ?></a></th>
                        <th scope="col">Détail<?= empty($isClient) ? ' / action' : '' ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($appointments as $row): ?>
                    <?php
                    $appointment = $row['appointment'];
                    $client = $appointment->client;
                    $statusError = $statusErrors[(string) $appointment->id] ?? null;
                    $statusValue = $statusValues[(string) $appointment->id] ?? '';
                    ?>
                    <tr>
                        <th scope="row">#<?= $escape($appointment->id) ?></th>
                        <td><?= $escape($appointment->date_heure) ?></td>
                        <?php if (empty($isClient)): ?>
                            <td>
                                <?php if ($client): ?>
                                    <?= $escape($client->prenom . ' ' . $client->nom) ?><br>
                                    <span class="muted"><?= $escape($client->email) ?></span>
                                <?php else: ?>
                                    Client indisponible
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                        <td>
                            <ul class="table-service-list">
                                <?php foreach ($row['details'] as $detail): ?>
                                    <?php $service = $detail->service; ?>
                                    <li><?= $escape($service ? $service->libelle : 'Service supprimé') ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </td>
                        <td><?= $escape(number_format((float) $row['total'], 2, ',', ' ')) ?> Ar</td>
                        <td><span class="status-badge"><?= $escape($row['statusLabel']) ?></span></td>
                        <td class="appointment-actions">
                            <a href="/rendez-vous/<?= $escape($appointment->id) ?>">Voir le détail</a>
                            <?php if ($row['availableStatuses'] !== []): ?>
                                <form method="post" action="/rendez-vous/<?= $escape($appointment->id) ?>/status">
                                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken ?? '') ?>">
                                    <input type="hidden" name="return_to" value="<?= $escape($currentListUrl ?? '/rendez-vous') ?>">
                                    <label class="sr-only" for="status-<?= $escape($appointment->id) ?>">Nouveau statut du rendez-vous #<?= $escape($appointment->id) ?></label>
                                    <select id="status-<?= $escape($appointment->id) ?>" name="status_id" required aria-invalid="<?= is_string($statusError) ? 'true' : 'false' ?>" <?= is_string($statusError) ? 'aria-describedby="status-error-' . $escape($appointment->id) . '"' : '' ?>>
                                        <?php foreach ($row['availableStatuses'] as $status): ?>
                                            <option value="<?= $escape($status['id']) ?>" <?= (string) $statusValue === (string) $status['id'] ? 'selected' : '' ?>><?= $escape($status['libelle']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit">Mettre à jour</button>
                                </form>
                            <?php endif; ?>
                            <?php if (is_string($statusError)): ?><span class="field-error" id="status-error-<?= $escape($appointment->id) ?>" role="alert"><?= $escape($statusError) ?></span><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
<script src="/js/form-submit.js" defer></script>
</div>
</div>
</body>
</html>
