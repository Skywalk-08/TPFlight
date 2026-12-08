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
    <title>Détails du client — <?= $escape($client->prenom . ' ' . $client->nom) ?></title>
   
</head>
<body>
    <main>
        <p><a href="/clients">← Retour à la liste des clients</a></p>
        <h1><?= $escape($client->prenom . ' ' . $client->nom) ?></h1>

        <h2>Informations du compte</h2>
        <dl>
            <dt>Identifiant</dt>
            <dd><?= (int) $client->id ?></dd>

            <dt>Adresse e-mail</dt>
            <dd><?= $escape($client->email) ?></dd>
        </dl>

        <h2>Fiche client</h2>
        <dl>
            <dt>Genre</dt>
            <dd><?= $escape($client->fiche->genre) ?></dd>

            <dt>Date de naissance</dt>
            <dd><?= $escape($client->fiche->date_naissance) ?></dd>

            <dt>Description</dt>
            <dd><?= nl2br($escape($client->fiche->description ?? 'Aucune description.')) ?></dd>
        </dl>
    </main>
</body>
</html>
