<?php

declare(strict_types=1);

$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <title><?= !empty($isClient) ? 'Mes rendez-vous' : 'Gestion des rendez-vous' ?></title>
</head>
<body>
<main>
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
        <?php foreach ($appointments as $row): ?>
            <?php
            $appointment = $row['appointment'];
            $client = $appointment->client;
            ?>
            <section>
                <h2><a href="/rendez-vous/<?= $escape($appointment->id) ?>">Rendez-vous #<?= $escape($appointment->id) ?></a></h2>
                <?php if (empty($isClient) && $client): ?>
                    <p>Client : <?= $escape($client->prenom . ' ' . $client->nom) ?> (<?= $escape($client->email) ?>)</p>
                <?php endif; ?>
                <p>Date : <?= $escape($appointment->date_heure) ?></p>
                <p>Statut : <?= $escape($row['statusLabel']) ?></p>

                <h3>Services</h3>
                <ul>
                    <?php foreach ($row['details'] as $detail): ?>
                        <?php $service = $detail->service; ?>
                        <li>
                            <?= $escape($service ? $service->libelle : 'Service supprimé') ?>
                            — <?= $escape(number_format((float) $detail->unit_price, 2, ',', ' ')) ?> Ar
                        </li>
                    <?php endforeach; ?>
                </ul>
                <p>Total : <?= $escape(number_format((float) $row['total'], 2, ',', ' ')) ?> Ar</p>

                <?php if ($row['availableStatuses'] !== []): ?>
                    <form method="post" action="/rendez-vous/<?= $escape($appointment->id) ?>/status">
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken ?? '') ?>">
                        <label for="status-<?= $escape($appointment->id) ?>">Changer le statut</label>
                        <select id="status-<?= $escape($appointment->id) ?>" name="status_id" required>
                            <?php foreach ($row['availableStatuses'] as $status): ?>
                                <option value="<?= $escape($status['id']) ?>"><?= $escape($status['libelle']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit">Mettre à jour</button>
                    </form>
                <?php endif; ?>
            </section>
            <hr>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
</body>
</html>
