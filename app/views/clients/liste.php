<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Liste des clients</title>
</head>
<body>
    <h1>Liste des clients</h1>

    <?php if (empty($clients)): ?>
        <p>Aucun client enregistré.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($clients as $client): ?>
                <li>
                    <?= htmlspecialchars($client->prenom, ENT_QUOTES, 'UTF-8') ?>
                    <?= htmlspecialchars($client->nom, ENT_QUOTES, 'UTF-8') ?>
                    — <?= htmlspecialchars($client->email, ENT_QUOTES, 'UTF-8') ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</body>
</html>
