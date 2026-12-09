<?php

declare(strict_types=1);

$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$selectedServiceIds = isset($selectedServiceIds) && is_array($selectedServiceIds)
    ? array_values(array_unique(array_map('strval', $selectedServiceIds)))
    : [];
if ($selectedServiceIds === []) {
    $selectedServiceIds = [''];
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="stylesheet" href="/css/app.css">
    <title>Demander un rendez-vous</title>
</head>
<body>
<header class="site-header">
    <a class="brand" href="/clients/dashboard">Cabinet dentaire</a>
    <nav aria-label="Navigation principale">
        <a href="/services">Soins</a>
        <a href="/rendez-vous">Mes rendez-vous</a>
        <a href="/auth/logout">Déconnexion</a>
    </nav>
</header>
<main>

<h1>Demander un rendez-vous</h1>

<?php if (!empty($created)): ?>
    <p role="status">Votre demande de rendez-vous a été enregistrée.</p>
    <?php if (isset($bookingTotal) && is_string($bookingTotal)): ?>
        <p>Total des services : <?= $escape(number_format((float) $bookingTotal, 2, ',', ' ')) ?> Ar</p>
    <?php endif; ?>
<?php endif; ?>

<?php if (isset($error) && is_string($error) && $error !== ''): ?>
    <p role="alert"><?= $escape($error) ?></p>
<?php endif; ?>

<form method="post" action="">
    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken ?? '') ?>">

    <div>
        <label for="date">Date du rendez-vous</label>
        <input
            id="date"
            name="date"
            type="date"
            value="<?= $escape($date ?? '') ?>"
            required
        >
    </div>

    <div>
        <label for="heure">Heure du rendez-vous</label>
        <input
            id="heure"
            name="heure"
            type="time"
            value="<?= $escape($heure ?? '') ?>"
            required
        >
    </div>

    <fieldset>
        <legend>Services souhaités</legend>
        <?php if (!empty($services)): ?>
            <div id="service-rows" data-service-count="<?= count($services) ?>">
                <?php foreach ($selectedServiceIds as $selectedServiceId): ?>
                    <div class="service-row">
                        <label>
                            Service
                            <select name="service_ids[]" required>
                                <option value="">Choisir un service</option>
                                <?php foreach ($services as $service): ?>
                                    <?php $serviceId = (string) $service->id; ?>
                                    <?php $serviceLabel = $service->libelle . ' — ' . number_format((float) $service->prix, 2, ',', ' ') . ' Ar'; ?>
                                    <?php if (!empty($service->categorie_libelle)): ?>
                                        <?php $serviceLabel .= ' (' . $service->categorie_libelle . ')'; ?>
                                    <?php endif; ?>
                                    <option
                                        value="<?= $escape($serviceId) ?>"
                                        <?= $selectedServiceId === $serviceId ? 'selected' : '' ?>
                                    ><?= $escape($serviceLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <button type="button" class="remove-service" aria-label="Retirer ce service">−</button>
                    </div>
                <?php endforeach; ?>
            </div>

            <template id="service-row-template">
                <div class="service-row">
                    <label>
                        Service
                        <select name="service_ids[]" required>
                            <option value="">Choisir un service</option>
                            <?php foreach ($services as $service): ?>
                                <?php $serviceId = (string) $service->id; ?>
                                <?php $serviceLabel = $service->libelle . ' — ' . number_format((float) $service->prix, 2, ',', ' ') . ' Ar'; ?>
                                <?php if (!empty($service->categorie_libelle)): ?>
                                    <?php $serviceLabel .= ' (' . $service->categorie_libelle . ')'; ?>
                                <?php endif; ?>
                                <option value="<?= $escape($serviceId) ?>"><?= $escape($serviceLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <button type="button" class="remove-service" aria-label="Retirer ce service">−</button>
                </div>
            </template>

            <button type="button" id="add-service" hidden>+ Ajouter un service</button>
        <?php else: ?>
            <p>Aucun service n’est disponible pour le moment.</p>
        <?php endif; ?>
    </fieldset>

    <button type="submit" <?= empty($services) ? 'disabled' : '' ?>>Envoyer la demande</button>
</form>

<script src="/js/booking-rdv.js" defer></script>
</main>
</body>
</html>
