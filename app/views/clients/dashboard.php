<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="stylesheet" href="/css/app.css">
    <title>Mon espace client</title>
</head>
<body class="app-page">
    <div class="app-layout">
        <?php $sidebarRole = 'client'; $activeNav = 'dashboard'; require __DIR__ . '/../partials/sidebar.php'; ?>
        <div class="app-main">
            <header class="app-topbar"><span>Tableau de bord</span><span class="topbar-caption">Espace client</span></header>
    <main class="page-content">
        <?php if ((!isset($notificationsEnabled) || $notificationsEnabled) && isset($successMessage) && is_string($successMessage) && $successMessage !== ''): ?>
            <p role="status"><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <h1>Bienvenue <?= htmlspecialchars($client['prenom'], ENT_QUOTES, 'UTF-8') ?></h1>
        <h2>Mes informations</h2>
        <dl>
            <dt>Nom</dt>
            <dd><?= htmlspecialchars($client['nom'], ENT_QUOTES, 'UTF-8') ?></dd>
            <dt>Prénom</dt>
            <dd><?= htmlspecialchars($client['prenom'], ENT_QUOTES, 'UTF-8') ?></dd>
            <dt>Adresse e-mail</dt>
            <dd><?= htmlspecialchars($client['email'], ENT_QUOTES, 'UTF-8') ?></dd>
            <dt>Genre</dt>
            <dd><?= htmlspecialchars($fiche['genre'] ?? '', ENT_QUOTES, 'UTF-8') ?></dd>
            <dt>Date de naissance</dt>
            <dd><?= htmlspecialchars($fiche['date_naissance'] ?? '', ENT_QUOTES, 'UTF-8') ?></dd>
            <dt>Description</dt>
            <dd><?= htmlspecialchars($fiche['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></dd>
        </dl>
        <p><a href="/rendez-vous">Mes rendez-vous</a> · <a href="/rendez-vous/booking">Demander un rendez-vous</a></p>
        <p><a href="/auth/logout">Se déconnecter</a></p>
    </main>
        </div>
    </div>
</body>
</html>
