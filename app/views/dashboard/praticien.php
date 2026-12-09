<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="stylesheet" href="/css/app.css">
    <title>Espace praticien</title>
</head>
<body>
    <header class="site-header">
        <a class="brand" href="/praticien/dashboard">Cabinet dentaire</a>
        <nav aria-label="Navigation principale">
            <a href="/rendez-vous">Rendez-vous</a>
            <a href="/services">Services</a>
            <a href="/auth/logout">Déconnexion</a>
        </nav>
    </header>
    <main>
        <p class="eyebrow">Espace praticien</p>
        <h1>Bienvenue dans votre espace</h1>
        <p>Accédez au suivi des rendez-vous et aux informations sur les soins.</p>
        <section class="dashboard-grid" aria-label="Outils du praticien">
            <article class="dashboard-card">
                <h2>Rendez-vous</h2>
                <p>Consultez les rendez-vous et suivez leur évolution.</p>
                <a class="button-link" href="/rendez-vous">Voir les rendez-vous</a>
            </article>
            <article class="dashboard-card">
                <h2>Services</h2>
                <p>Consultez le catalogue des soins proposés au cabinet.</p>
                <a class="button-link" href="/services">Voir les services</a>
            </article>
        </section>
    </main>
</body>
</html>
