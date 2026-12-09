<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="stylesheet" href="/css/app.css">
    <title>Liste des clients</title>
</head>
<body class="app-page">
    <div class="app-layout">
        <?php require __DIR__ . '/../partials/sidebar.php'; ?>
        <div class="app-main">
            <header class="app-topbar"><span>Gestion des clients</span><span class="topbar-caption">Espace équipe</span></header>
    <main class="page-content">
    <h1>Liste des clients</h1>
    <p><a href="/rendez-vous">Gérer les rendez-vous</a></p>

    <?php if ($updated): ?>
        <p role="status">Le client a ete modifie avec succes.</p>
    <?php endif; ?>
    <?php if ($deleted ?? false): ?>
        <p role="status">Le client a ete supprime.</p>
    <?php endif; ?>
    <?php if ($deleteError ?? false): ?>
        <p role="alert">Ce client a des rendez-vous associes et ne peut pas etre supprime.</p>
    <?php endif; ?>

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
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($clients as $client): ?>
                <tr>
                    <td><a href="<?= htmlspecialchars("/clients/" . (int) $client['id'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($client['nom'], ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars($client['prenom'], ENT_QUOTES, 'UTF-8') ?></a></td>
                    <td><?= htmlspecialchars($client['email'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($client['genre'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($client['date_naissance'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($client['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <a href="/clients/<?= (int) $client['id'] ?>/edit">Modifier</a>
                        <form method="post" action="/clients/<?= (int) $client['id'] ?>/delete"
                              onsubmit="return confirm('Voulez-vous vraiment supprimer ce client ?');">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit">Supprimer</button>
                        </form>
                    </td>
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
    </main>
    <script src="/js/form-submit.js" defer></script>
        </div>
    </div>
</body>
</html>
