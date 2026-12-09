<?php

declare(strict_types=1);

$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$sortUrl = static function (string $column) use ($sort, $direction): string {
    $nextDirection = $sort === $column && $direction === 'asc' ? 'desc' : 'asc';
    return '?' . http_build_query(['sort' => $column, 'direction' => $nextDirection]);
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

    <?php if (empty($appointments)): ?>
        <p>Aucun rendez-vous à afficher.</p>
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
                                    <label class="sr-only" for="status-<?= $escape($appointment->id) ?>">Nouveau statut du rendez-vous #<?= $escape($appointment->id) ?></label>
                                    <select id="status-<?= $escape($appointment->id) ?>" name="status_id" required>
                                        <?php foreach ($row['availableStatuses'] as $status): ?>
                                            <option value="<?= $escape($status['id']) ?>"><?= $escape($status['libelle']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit">Mettre à jour</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
</div>
</div>
</body>
</html>
