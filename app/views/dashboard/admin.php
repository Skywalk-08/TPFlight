<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="stylesheet" href="/css/app.css">
    <title>Espace administrateur</title>
</head>
<body class="app-page">
    <div class="app-layout">
        <?php $sidebarRole = 'admin'; $activeNav = 'dashboard'; require __DIR__ . '/../partials/sidebar.php'; ?>
        <div class="app-main">
            <header class="app-topbar"><span>Tableau de bord</span><span class="topbar-caption">Espace administrateur</span></header>
    <main class="page-content">
        <p class="eyebrow">Espace administrateur</p>
        <h1>Bienvenue dans votre espace</h1>
        <p>Gérez les clients, les rendez-vous et les services du cabinet.</p>
        <section class="dashboard-grid" aria-label="Gestion du cabinet">
            <article class="dashboard-card">
                <h2>Clients</h2>
                <p>Consultez les dossiers clients et gérez leurs informations.</p>
                <a class="button-link" href="/clients">Gérer les clients</a>
            </article>
            <article class="dashboard-card">
                <h2>Rendez-vous</h2>
                <p>Consultez les demandes et suivez leur statut.</p>
                <a class="button-link" href="/rendez-vous">Gérer les rendez-vous</a>
            </article>
            <article class="dashboard-card">
                <h2>Services</h2>
                <p>Consultez et gérez le catalogue des soins proposés.</p>
                <a class="button-link" href="/services">Gérer les services</a>
            </article>
        </section>
    </main>
        </div>
    </div>
</body>
</html>
