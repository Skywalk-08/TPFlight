<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="stylesheet" href="/css/app.css">
    <title>Mon espace client</title>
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
</body>
</html>
