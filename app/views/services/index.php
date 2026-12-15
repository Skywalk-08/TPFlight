<?php
$sortUrl = static function (string $column) use ($sort, $direction, $categoryId, $minPrice, $maxPrice, $search): string {
    $nextDirection = $sort === $column && $direction === 'asc' ? 'desc' : 'asc';
    return '?' . http_build_query(['sort' => $column, 'direction' => $nextDirection, 'categorie_id' => $categoryId, 'min_price' => $minPrice, 'max_price' => $maxPrice, 'q' => $search]);
};
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="stylesheet" href="/css/app.css">
    <title>Services dentaires</title>
</head>
<body class="app-page">
    <div class="app-layout">
        <?php require __DIR__ . '/../partials/sidebar.php'; ?>
        <div class="app-main">
            <header class="app-topbar"><span>Services dentaires</span><span class="topbar-caption">Catalogue des soins</span></header>
    <main class="page-content">
        <h1>Services dentaires</h1>
        <?php if ($canWrite): ?>
            <p><a href="/services/new">Créer un service</a></p>
        <?php endif; ?>
        <?php if ((!isset($notificationsEnabled) || $notificationsEnabled) && !empty($successMessage)): ?><p role="status"><?= htmlspecialchars((string) $successMessage, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
        <?php if ((!isset($notificationsEnabled) || $notificationsEnabled) && $deleted): ?><p role="status">Le service a été supprimé.</p><?php endif; ?>
        <?php if ($deleteError): ?><p role="alert">Ce service est utilisé par un ou plusieurs rendez-vous et ne peut pas être supprimé.</p><?php endif; ?>

        <form method="get" action="/services">
            <input type="hidden" name="sort" value="<?= htmlspecialchars($sort, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="direction" value="<?= htmlspecialchars($direction, ENT_QUOTES, 'UTF-8') ?>">
            <label for="search">Rechercher un service</label>
            <input type="search" id="search" name="q" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="Nom du service ou catégorie…">
            <label for="categorie_id">Filtrer par catégorie</label>
            <select id="categorie_id" name="categorie_id">
                <option value="">Toutes les catégories</option>
                <?php foreach ($categories as $categorie): ?>
                    <option value="<?= (int) $categorie->id ?>" <?= $categoryId === (int) $categorie->id ? 'selected' : '' ?>>
                        <?= htmlspecialchars((string) $categorie->libelle, ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <label for="min_price">Prix minimum</label>
            <input type="number" id="min_price" name="min_price" min="0" step="0.01" value="<?= $minPrice === null ? '' : htmlspecialchars((string) $minPrice, ENT_QUOTES, 'UTF-8') ?>">
            <label for="max_price">Prix maximum</label>
            <input type="number" id="max_price" name="max_price" min="0" step="0.01" value="<?= $maxPrice === null ? '' : htmlspecialchars((string) $maxPrice, ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit">Filtrer</button>
            <a href="/services">Effacer les filtres</a>
        </form>
        <script>
            const searchInput = document.getElementById('search');
            let searchDelay;
            searchInput.addEventListener('input', () => {
                clearTimeout(searchDelay);
                searchDelay = setTimeout(() => searchInput.form.requestSubmit(), 400);
            });
        </script>

        <?php if (empty($services)): ?>
            <?php $hasServiceCriteria = $search !== '' || $categoryId !== null || $minPrice !== null || $maxPrice !== null; ?>
            <div class="empty-state">
                <p class="empty-state-title"><?= $hasServiceCriteria ? 'Aucun service ne correspond à la recherche et aux filtres.' : 'Aucun service n’est disponible pour le moment.' ?></p>
                <p class="empty-state-hint">
                    <?= $hasServiceCriteria
                        ? 'Ajustez la catégorie, la fourchette de prix ou le texte recherché, ou réinitialisez les filtres.'
                        : ($canWrite ? 'Ajoutez un premier soin au catalogue pour qu’il soit visible lors de la prise de rendez-vous.' : 'Revenez plus tard ou contactez le secrétariat pour plus d’informations.') ?>
                </p>
                <?php if ($hasServiceCriteria): ?>
                    <p class="empty-state-action"><a class="button-link" href="/services">Effacer les filtres</a></p>
                <?php elseif ($canWrite): ?>
                    <p class="empty-state-action"><a class="button-link" href="/services/new">Créer un service</a></p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table>
                    <caption class="sr-only">Catalogue des services dentaires</caption>
                    <thead>
                        <tr>
                            <th scope="col"><a href="<?= htmlspecialchars($sortUrl('categorie'), ENT_QUOTES, 'UTF-8') ?>">Catégorie<?= $sort === 'categorie' ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
                            <th scope="col"><a href="<?= htmlspecialchars($sortUrl('libelle'), ENT_QUOTES, 'UTF-8') ?>">Service<?= $sort === 'libelle' ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
                            <th scope="col"><a href="<?= htmlspecialchars($sortUrl('prix'), ENT_QUOTES, 'UTF-8') ?>">Prix<?= $sort === 'prix' ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
                            <th scope="col">Détail</th>
                            <?php if ($canWrite): ?><th scope="col">Actions</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($services as $service): ?>
                        <tr>
                            <td><?= htmlspecialchars((string) $service->categorie_libelle, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $service->libelle, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= number_format((float) $service->prix, 0, ',', ' ') ?> Ar</td>
                            <td><a href="/services/<?= (int) $service->id ?>">Voir le détail</a></td>
                            <?php if ($canWrite): ?>
                                <td>
                                    <a href="/services/<?= (int) $service->id ?>/edit">Modifier</a>
                                    <form method="post" action="/services/<?= (int) $service->id ?>/delete" onsubmit="return confirm('Voulez-vous vraiment supprimer ce service ?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                        <button type="submit">Supprimer</button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>
    <script src="/js/form-submit.js" defer></script>
        </div>
    </div>
</body>
</html>
