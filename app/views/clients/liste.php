<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <title>Liste des clients</title>
</head>
<body>
    <h1>Liste des clients</h1>

    <?php if (empty($clients)): ?>
        <p>Aucun client enregistré.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th scope="col">Nom & Prénom</th>
                    <th scope="col">E-mail</th>
                    <th scope="col">Genre</th>
                    <th scope="col">Date de naissance</th>
                    <th scope="col">Description</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($clients as $client): ?>
                <tr>
                    <td><a href="<?= htmlspecialchars("/clients/" . (int) $client->id, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($client->nom, ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars($client->prenom, ENT_QUOTES, 'UTF-8') ?></a></td>
                    <td><?= htmlspecialchars($client->email, ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($client->fiche->genre ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($client->fiche->date_naissance ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($client->fiche->description ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <nav aria-label="Pagination">
            <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?>">Précédent</a>
            <?php endif; ?>

            <span>Page <?= $page ?> sur <?= $totalPages ?></span>

            <?php if ($page < $totalPages): ?>
                <a href="?page=<?= $page + 1 ?>">Suivant</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</body>
</html>
