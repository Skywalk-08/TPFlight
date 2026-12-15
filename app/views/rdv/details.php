<?php

declare(strict_types=1);

$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$statusErrors = isset($statusErrors) && is_array($statusErrors) ? $statusErrors : [];
$statusValues = isset($statusValues) && is_array($statusValues) ? $statusValues : [];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="stylesheet" href="/css/app.css">
    <title>Détail du rendez-vous #<?= $escape($appointment->id) ?></title>
</head>
<body class="app-page">
<div class="app-layout">
    <?php require __DIR__ . '/../partials/sidebar.php'; ?>
    <div class="app-main">
<header class="app-topbar"><span>Détail du rendez-vous</span><span class="topbar-caption">Cabinet dentaire</span></header>
<main class="page-content">
    <?php
    $breadcrumbs = [
        ['label' => 'Tableau de bord', 'href' => $dashboardPaths[$sidebarRole] ?? '/'],
        ['label' => !empty($isClient) ? 'Mes rendez-vous' : 'Rendez-vous', 'href' => '/rendez-vous'],
        ['label' => 'Rendez-vous #' . (int) $appointment->id, 'href' => null],
    ];
    require __DIR__ . '/../partials/breadcrumb.php';
    ?>
    <?php $statusError = $statusErrors[(string) $appointment->id] ?? null; ?>
    <?php $statusValue = $statusValues[(string) $appointment->id] ?? ''; ?>
    <p><a href="/rendez-vous">← Retour à la liste des rendez-vous</a></p>
    <h1>Rendez-vous #<?= $escape($appointment->id) ?></h1>

    <?php if (isset($message) && is_string($message) && $message !== ''): ?>
        <p role="status"><?= $escape($message) ?></p>
    <?php endif; ?>

    <?php if (empty($isClient) && $client): ?>
        <section>
            <h2>Client</h2>
            <p><?= $escape($client->prenom . ' ' . $client->nom) ?></p>
            <p><a href="mailto:<?= $escape($client->email) ?>"><?= $escape($client->email) ?></a></p>
        </section>
    <?php endif; ?>

    <section>
        <h2>Rendez-vous</h2>
        <p>Date et heure : <?= $escape($appointment->date_heure) ?></p>
        <p>Statut : <span class="status-badge"><?= $escape($statusLabel) ?></span></p>
    </section>

    <section>
        <h2>Services demandés</h2>
        <?php if (empty($details)): ?>
            <p>Aucun service n’est associé à ce rendez-vous.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th scope="col">Service</th>
                        <th scope="col">Prix unitaire</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($details as $detail): ?>
                        <?php $service = $detail->service; ?>
                        <tr>
                            <td><?= $escape($service ? $service->libelle : 'Service supprimé') ?></td>
                            <td><?= $escape(number_format((float) $detail->unit_price, 2, ',', ' ')) ?> Ar</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        <p><strong>Total :</strong> <?= $escape(number_format((float) $total, 2, ',', ' ')) ?> Ar</p>
    </section>

    <?php if ($availableStatuses !== []): ?>
        <form method="post" action="/rendez-vous/<?= $escape($appointment->id) ?>/status">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken ?? '') ?>">
            <input type="hidden" name="return_to" value="/rendez-vous/<?= $escape($appointment->id) ?>">
            <label for="status">Changer le statut</label>
            <select id="status" name="status_id" required aria-invalid="<?= is_string($statusError) ? 'true' : 'false' ?>" <?= is_string($statusError) ? 'aria-describedby="status-error"' : '' ?>>
                <?php foreach ($availableStatuses as $status): ?>
                    <option value="<?= $escape($status['id']) ?>" <?= (string) $statusValue === (string) $status['id'] ? 'selected' : '' ?>><?= $escape($status['libelle']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (is_string($statusError)): ?><span class="field-error" id="status-error" role="alert"><?= $escape($statusError) ?></span><?php endif; ?>
            <button type="submit">Mettre à jour</button>
        </form>
    <?php elseif (is_string($statusError)): ?>
        <p class="field-error" role="alert"><?= $escape($statusError) ?></p>
    <?php endif; ?>

    <section>
        <h2>Historique des statuts</h2>
        <?php if (empty($history)): ?>
            <p>Aucun historique disponible.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($history as $event): ?>
                    <?php $eventStatus = $event->status; ?>
                    <?php $ancienStatus = $event->ancienStatus; ?>
                    <?php $eventUser = $event->utilisateur; ?>
                    <li>
                        <?= $escape($event->date_heure) ?> —
                        <?php if ($ancienStatus): ?>
                            <?= $escape($ancienStatus->libelle) ?> →
                        <?php endif; ?>
                        <span class="status-badge"><?= $escape($eventStatus ? $eventStatus->libelle : 'Statut inconnu') ?></span>
                        <?php if ($eventUser): ?>
                            (<?= $escape($eventUser->prenom . ' ' . $eventUser->nom) ?>)
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</main>
<script src="/js/form-submit.js" defer></script>
</div>
</div>
</body>
</html>
