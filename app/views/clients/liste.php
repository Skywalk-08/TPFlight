<?php
$sortUrl = static function (string $column) use ($sort, $direction, $genreFilter, $minAge, $maxAge, $search): string {
    $nextDirection = $sort === $column && $direction === 'asc' ? 'desc' : 'asc';
    return '?' . http_build_query(['sort' => $column, 'direction' => $nextDirection, 'genre' => $genreFilter, 'min_age' => $minAge, 'max_age' => $maxAge, 'q' => $search]);
};
$pageUrl = static function (int $targetPage) use ($sort, $direction, $genreFilter, $minAge, $maxAge, $search): string {
    return '?' . http_build_query(['page' => $targetPage, 'sort' => $sort, 'direction' => $direction, 'genre' => $genreFilter, 'min_age' => $minAge, 'max_age' => $maxAge, 'q' => $search]);
};
?>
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

    <form method="get" action="/clients">
        <input type="hidden" name="sort" value="<?= htmlspecialchars($sort, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="direction" value="<?= htmlspecialchars($direction, ENT_QUOTES, 'UTF-8') ?>">
        <label for="search">Rechercher un client</label>
        <input type="search" id="search" name="q" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="Nom, prénom, e-mail…">
        <label for="genre">Genre</label>
        <select id="genre" name="genre">
            <option value="">Tous</option>
            <?php foreach (['femme' => 'Femme', 'homme' => 'Homme', 'autre' => 'Autre'] as $genreValue => $genreLabel): ?>
                <option value="<?= $genreValue ?>" <?= $genreFilter === $genreValue ? 'selected' : '' ?>><?= $genreLabel ?></option>
            <?php endforeach; ?>
        </select>
        <label for="min_age">Âge minimum</label>
        <input type="number" id="min_age" name="min_age" min="0" max="120" value="<?= $minAge === null ? '' : (int) $minAge ?>">
        <label for="max_age">Âge maximum</label>
        <input type="number" id="max_age" name="max_age" min="0" max="120" value="<?= $maxAge === null ? '' : (int) $maxAge ?>">
        <button type="submit">Filtrer</button>
        <a href="/clients">Effacer les filtres</a>
    </form>
    <script>
        const searchInput = document.getElementById('search');
        let searchDelay;
        searchInput.addEventListener('input', () => {
            clearTimeout(searchDelay);
            searchDelay = setTimeout(() => searchInput.form.requestSubmit(), 400);
        });
    </script>

    <?php if ((!isset($notificationsEnabled) || $notificationsEnabled) && $updated): ?>
        <p role="status">Le client a ete modifie avec succes.</p>
    <?php endif; ?>
    <?php if ((!isset($notificationsEnabled) || $notificationsEnabled) && ($deleted ?? false)): ?>
        <p role="status">Le client a ete supprime.</p>
    <?php endif; ?>
    <?php if ($deleteError ?? false): ?>
        <p role="alert">Ce client a des rendez-vous associes et ne peut pas etre supprime.</p>
    <?php endif; ?>

    <?php if (empty($clients)): ?>
        <?php $hasClientCriteria = $search !== '' || $genreFilter !== '' || $minAge !== null || $maxAge !== null; ?>
        <div class="empty-state">
            <p class="empty-state-title"><?= $hasClientCriteria ? 'Aucun client ne correspond à la recherche et aux filtres.' : 'Aucun client enregistré.' ?></p>
            <p class="empty-state-hint">
                <?= $hasClientCriteria
                    ? 'Modifiez vos critères de recherche ou réinitialisez les filtres pour afficher tous les clients.'
                    : 'Les clients inscrits depuis la page d’inscription apparaîtront automatiquement dans cette liste.' ?>
            </p>
            <?php if ($hasClientCriteria): ?>
                <p class="empty-state-action"><a class="button-link" href="/clients">Effacer les filtres</a></p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th scope="col"><a href="<?= htmlspecialchars($sortUrl('nom'), ENT_QUOTES, 'UTF-8') ?>">Nom<?= $sort === 'nom' ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
                    <th scope="col"><a href="<?= htmlspecialchars($sortUrl('prenom'), ENT_QUOTES, 'UTF-8') ?>">Prénom<?= $sort === 'prenom' ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
                    <th scope="col"><a href="<?= htmlspecialchars($sortUrl('email'), ENT_QUOTES, 'UTF-8') ?>">E-mail<?= $sort === 'email' ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
                    <th scope="col"><a href="<?= htmlspecialchars($sortUrl('email_verified_at'), ENT_QUOTES, 'UTF-8') ?>">Email vérifié<?= $sort === 'email_verified_at' ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
                    <th scope="col"><a href="<?= htmlspecialchars($sortUrl('genre'), ENT_QUOTES, 'UTF-8') ?>">Genre<?= $sort === 'genre' ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
                    <th scope="col"><a href="<?= htmlspecialchars($sortUrl('age'), ENT_QUOTES, 'UTF-8') ?>">Âge<?= $sort === 'age' ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
                    <th scope="col"><a href="<?= htmlspecialchars($sortUrl('description'), ENT_QUOTES, 'UTF-8') ?>">Description<?= $sort === 'description' ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($clients as $client): ?>
                <tr>
                    <td><a href="<?= htmlspecialchars("/clients/" . (int) $client['id'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($client['nom'], ENT_QUOTES, 'UTF-8') ?></a></td>
                    <td><?= htmlspecialchars($client['prenom'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($client['email'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <?php if (!empty($client['email_verified_at'])): ?>
                            <span class="status-badge status-badge--verified" title="Vérifié le <?= htmlspecialchars((string) $client['email_verified_at'], ENT_QUOTES, 'UTF-8') ?>">
                                ✓ Vérifié
                            </span>
                        <?php else: ?>
                            <span class="status-badge status-badge--unverified" title="Accès limité tant que l'adresse n'est pas vérifiée">
                                ✕ Non vérifié
                            </span>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($client['genre'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($client['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <a href="/clients/<?= (int) $client['id'] ?>/edit">Modifier</a>
                        <form method="post" action="/clients/<?= (int) $client['id'] ?>/delete"
                              onsubmit="return confirm('Voulez-vous vraiment supprimer ce client ?');">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <nav aria-label="Pagination">
            <?php if ($page > 1): ?>
                <a href="<?= htmlspecialchars($pageUrl($page - 1), ENT_QUOTES, 'UTF-8') ?>">Précédent</a>
            <?php endif; ?>

            <span>Page <?= $page ?> sur <?= $totalPages ?></span>

            <?php if ($page < $totalPages): ?>
                <a href="<?= htmlspecialchars($pageUrl($page + 1), ENT_QUOTES, 'UTF-8') ?>">Suivant</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
    </main>
    <script src="/js/form-submit.js" defer></script>
        </div>
    </div>
</body>
</html>
