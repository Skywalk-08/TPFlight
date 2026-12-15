<?php
$sortUrl = static function (string $column, string $type) use ($sort, $direction, $search): string {
    $nextDirection = $sort === $column && $direction === 'asc' ? 'desc' : 'asc';
    return '/corbeille?' . http_build_query(['type' => $type, 'sort' => $column, 'direction' => $nextDirection, 'q' => $search]);
};
$pageUrl = static function (int $targetPage) use ($sort, $direction, $search): string {
    return '/corbeille?' . http_build_query(['page' => $targetPage, 'sort' => $sort, 'direction' => $direction, 'q' => $search]);
};
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="stylesheet" href="/css/app.css">
    <title>Corbeille — Éléments supprimés</title>
</head>
<body class="app-page">
    <div class="app-layout">
        <?php require __DIR__ . '/../partials/sidebar.php'; ?>
        <div class="app-main">
            <header class="app-topbar"><span>Corbeille</span><span class="topbar-caption">Éléments supprimés</span></header>
            <main class="page-content">
                <h1>Corbeille</h1>
                <p>Éléments dont la suppression est logique (restaurables ou supprimables définitivement).</p>

                <?php if ($message): ?>
                    <p role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <?php if ($error): ?>
                    <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>

                <form method="get" action="/corbeille">
                    <input type="hidden" name="sort" value="<?= htmlspecialchars($sort, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="direction" value="<?= htmlspecialchars($direction, ENT_QUOTES, 'UTF-8') ?>">
                    <label for="search">Rechercher</label>
                    <input type="search" id="search" name="q" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="Nom, e-mail, libellé de service…">
                    <button type="submit">Filtrer</button>
                    <a href="/corbeille">Effacer les filtres</a>
                </form>

                <?php if (empty($deletedClients) && empty($deletedServices)): ?>
                    <div class="empty-state">
                        <p class="empty-state-title">La corbeille est vide.</p>
                        <p class="empty-state-hint">Aucun élément supprimé n’a été trouvé.</p>
                    </div>
                <?php endif; ?>

                <section>
                    <h2>Clients supprimés</h2>
                    <?php if (empty($deletedClients)): ?>
                        <p>Aucun client dans la corbeille.</p>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col"><a href="<?= htmlspecialchars($sortUrl('nom', 'client'), ENT_QUOTES, 'UTF-8') ?>">Nom<?= $sort === 'nom' ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
                                    <th scope="col"><a href="<?= htmlspecialchars($sortUrl('prenom', 'client'), ENT_QUOTES, 'UTF-8') ?>">Prénom<?= $sort === 'prenom' ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
                                    <th scope="col"><a href="<?= htmlspecialchars($sortUrl('email', 'client'), ENT_QUOTES, 'UTF-8') ?>">E-mail<?= $sort === 'email' ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
                                    <th scope="col">Supprimé le</th>
                                    <th scope="col">Âge</th>
                                    <th scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($deletedClients as $client): ?>
                                <tr>
                                    <td><?= htmlspecialchars($client['nom'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($client['prenom'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($client['email'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) $client['deleted_at'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) ($client['age'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <form method="post" action="/corbeille/<?= (int) $client['id'] ?>/restore"
                                              onsubmit="return confirm('Restaurer ce client ?');">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                            <button type="submit">Restaurer</button>
                                        </form>
                                        <form method="post" action="/corbeille/<?= (int) $client['id'] ?>/delete"
                                              onsubmit="return confirm('Supprimer définitivement ce client ? Cette action est irréversible.');">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                            <button type="submit" class="button-delete">Supprimer définitivement</button>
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
                            <span>Page <?= $page ?> sur <?= $totalPagesClients ?></span>
                            <?php if ($page < $totalPagesClients): ?>
                                <a href="<?= htmlspecialchars($pageUrl($page + 1), ENT_QUOTES, 'UTF-8') ?>">Suivant</a>
                            <?php endif; ?>
                        </nav>
                    <?php endif; ?>
                </section>

                <section>
                    <h2>Services supprimés</h2>
                    <?php if (empty($deletedServices)): ?>
                        <p>Aucun service dans la corbeille.</p>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col"><a href="<?= htmlspecialchars($sortUrl('libelle', 'service'), ENT_QUOTES, 'UTF-8') ?>">Libellé<?= $sort === 'libelle' ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
                                    <th scope="col"><a href="<?= htmlspecialchars($sortUrl('categorie', 'service'), ENT_QUOTES, 'UTF-8') ?>">Catégorie<?= $sort === 'categorie' ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
                                    <th scope="col"><a href="<?= htmlspecialchars($sortUrl('prix', 'service'), ENT_QUOTES, 'UTF-8') ?>">Prix<?= $sort === 'prix' ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
                                    <th scope="col">Supprimé le</th>
                                    <th scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($deletedServices as $service): ?>
                                <tr>
                                    <td><?= htmlspecialchars((string) $service->libelle, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) ($service->categorie_libelle ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars(number_format((float) $service->prix, 2, ',', ' '), ENT_QUOTES, 'UTF-8') ?> Ar</td>
                                    <td><?= htmlspecialchars((string) $service->deleted_at, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <form method="post" action="/corbeille/service/<?= (int) $service->id ?>/restore"
                                              onsubmit="return confirm('Restaurer ce service ?');">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                            <button type="submit">Restaurer</button>
                                        </form>
                                        <form method="post" action="/corbeille/service/<?= (int) $service->id ?>/delete"
                                              onsubmit="return confirm('Supprimer définitivement ce service ? Cette action est irréversible.');">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                            <button type="submit" class="button-delete">Supprimer définitivement</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </section>
            </main>
            <script src="/js/form-submit.js" defer></script>
        </div>
    </div>
</body>
</html>
