<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="stylesheet" href="/css/app.css">
    <title>Espace secrétaire</title>
</head>
<body>
    <header class="site-header">
        <a class="brand" href="/secretaire/dashboard">Cabinet dentaire</a>
        <nav aria-label="Navigation principale">
            <a href="/clients">Clients</a>
            <a href="/rendez-vous">Rendez-vous</a>
            <a href="/services">Services</a>
            <a href="/auth/logout">Déconnexion</a>
        </nav>
    </header>
    <main>
        <p class="eyebrow">Espace secrétaire</p>
        <h1>Bienvenue dans votre espace</h1>
        <p>Retrouvez les outils utiles à l’accueil et au suivi des demandes.</p>
        <section class="dashboard-grid" aria-label="Outils du secrétariat">
            <article class="dashboard-card">
                <h2>Rendez-vous</h2>
                <p>Consultez les demandes et mettez à jour leur statut.</p>
                <a class="button-link" href="/rendez-vous">Voir les rendez-vous</a>
            </article>
            <article class="dashboard-card">
                <h2>Clients</h2>
                <p>Retrouvez les coordonnées et les dossiers des clients.</p>
                <a class="button-link" href="/clients">Consulter les clients</a>
            </article>
            <article class="dashboard-card">
                <h2>Services</h2>
                <p>Consultez les soins disponibles au cabinet.</p>
                <a class="button-link" href="/services">Voir les services</a>
            </article>
        </section>
    </main>
</body>
</html>
