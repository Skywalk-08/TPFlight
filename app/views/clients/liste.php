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
        <table>
            <thead>
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Nom</th>
                    <th scope="col">Prénom</th>
                    <th scope="col">E-mail</th>
                    <th scope="col">Genre</th>
                    <th scope="col">Date de naissance</th>
                    <th scope="col">Description</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($clients as $client): ?>
                <tr>
                    <td><?= (int) $client->id ?></td>
                    <td><?= htmlspecialchars($client->nom, ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($client->prenom, ENT_QUOTES, 'UTF-8') ?></td>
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
