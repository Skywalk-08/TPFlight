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
    <link rel="stylesheet" href="/css/app.css">
    <title>Détail du rendez-vous #<?= $escape($appointment->id) ?></title>
</head>
<body>
<header class="site-header">
    <a class="brand" href="/clients/dashboard">Cabinet dentaire</a>
    <nav aria-label="Navigation principale">
        <a href="/rendez-vous">Rendez-vous</a>
        <a href="/services">Services</a>
        <a href="/auth/logout">Déconnexion</a>
    </nav>
</header>
<main>
    <p><a href="/rendez-vous">Retour à la liste des rendez-vous</a></p>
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
            <label for="status">Changer le statut</label>
            <select id="status" name="status_id" required>
                <?php foreach ($availableStatuses as $status): ?>
                    <option value="<?= $escape($status['id']) ?>"><?= $escape($status['libelle']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Mettre à jour</button>
        </form>
    <?php endif; ?>

    <section>
        <h2>Historique des statuts</h2>
        <?php if (empty($history)): ?>
            <p>Aucun historique disponible.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($history as $event): ?>
                    <?php $eventStatus = $event->status; ?>
                    <li>
                        <?= $escape($event->date_heure) ?> —
                        <span class="status-badge"><?= $escape($eventStatus ? $eventStatus->libelle : 'Statut inconnu') ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
