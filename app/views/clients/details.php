<?php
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
    <title>Détails du client — <?= $escape($client['prenom'] . ' ' . $client['nom']) ?></title>
   
</head>
<body class="app-page">
    <div class="app-layout">
        <?php require __DIR__ . '/../partials/sidebar.php'; ?>
        <div class="app-main">
            <header class="app-topbar"><span>Dossier client</span><span class="topbar-caption">Gestion des clients</span></header>
    <main class="page-content">
        <?php
        $dashboardPaths = [
            'admin' => '/admin/dashboard',
            'secretaire' => '/secretaire/dashboard',
            'praticien' => '/praticien/dashboard',
            'client' => '/clients/dashboard',
        ];
        $roleKey = isset($sidebarRole) && is_string($sidebarRole) ? $sidebarRole : 'client';
        $breadcrumbs = [
            ['label' => 'Tableau de bord', 'href' => $dashboardPaths[$roleKey] ?? '/clients/dashboard'],
        ];
        if ($roleKey !== 'client') {
            $breadcrumbs[] = ['label' => 'Clients', 'href' => '/clients'];
        }
        $breadcrumbs[] = ['label' => $client['prenom'] . ' ' . $client['nom'], 'href' => null];
        require __DIR__ . '/../partials/breadcrumb.php';
        ?>
        <p><a href="/clients">← Retour à la liste des clients</a></p>
        <h1><?= $escape($client['prenom'] . ' ' . $client['nom']) ?></h1>

        <h2>Informations du compte</h2>
        <dl>
            <dt>Identifiant</dt>
            <dd><?= (int) $client['id'] ?></dd>

            <dt>Adresse e-mail</dt>
            <dd><?= $escape($client['email']) ?></dd>
        </dl>

        <h2>Fiche client</h2>
        <dl>
            <dt>Genre</dt>
            <dd><?= $escape($client['genre']) ?></dd>

            <dt>Date de naissance</dt>
            <dd><?= $escape($client['date_naissance']) ?></dd>

            <dt>Description</dt>
            <dd><?= nl2br($escape($client['description'] ?? 'Aucune description.')) ?></dd>
        </dl>
    </main>
        </div>
    </div>
</body>
</html>
