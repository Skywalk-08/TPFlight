<?php
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$pageUrl = static function (int $targetPage) use ($filters): string {
    return '/admin/journal?' . http_build_query(array_merge($filters, ['page' => $targetPage]));
};
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="stylesheet" href="/css/app.css">
    <title>Journal des actions</title>
</head>
<body class="app-page">
<div class="app-layout">
    <?php require __DIR__ . '/../partials/sidebar.php'; ?>
    <div class="app-main">
        <header class="app-topbar"><span>Administration</span><span class="topbar-caption">Traçabilité</span></header>
        <main class="page-content">
            <h1>Journal des actions sensibles</h1>
            <form method="get" action="/admin/journal">
                <label for="action">Action</label>
                <select name="action" id="action">
                    <option value="">Toutes</option>
                    <?php foreach ($actions as $availableAction): ?>
                        <option value="<?= $escape($availableAction) ?>" <?= $filters['action'] === $availableAction ? 'selected' : '' ?>><?= $escape($availableAction) ?></option>
                    <?php endforeach; ?>
                </select>
                <label for="user_id">Utilisateur</label>
                <select name="user_id" id="user_id">
                    <option value="">Tous</option>
                    <?php foreach ($users as $user): ?>
                        <option value="<?= (int) $user['id'] ?>" <?= $filters['user_id'] === (int) $user['id'] ? 'selected' : '' ?>><?= $escape($user['prenom'] . ' ' . $user['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
                <label for="date_from">Du</label>
                <input type="date" id="date_from" name="date_from" value="<?= $escape($filters['date_from']) ?>">
                <label for="date_to">Au</label>
                <input type="date" id="date_to" name="date_to" value="<?= $escape($filters['date_to']) ?>">
                <button type="submit">Filtrer</button>
                <a href="/admin/journal">Effacer</a>
            </form>

            <p><?= (int) $total ?> entrée(s) — page <?= (int) $page ?> sur <?= (int) $totalPages ?></p>
            <?php if ($entries === []): ?>
                <p role="status">Aucune action ne correspond aux filtres.</p>
            <?php else: ?>
                <table>
                    <thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Élément</th></tr></thead>
                    <tbody>
                    <?php foreach ($entries as $entry): ?>
                        <tr>
                            <td><?= $escape($entry['created_at']) ?></td>
                            <td><?= $entry['user_id'] === null ? 'Inconnu / supprimé' : $escape(($entry['prenom'] ?? '') . ' ' . ($entry['nom'] ?? '')) ?></td>
                            <td><?= $escape($entry['action']) ?></td>
                            <td><?= $entry['entity_type'] === null ? '—' : $escape($entry['entity_type'] . ' #' . $entry['entity_id']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <nav aria-label="Pagination">
                <?php if ($page > 1): ?><a href="<?= $escape($pageUrl($page - 1)) ?>">Page précédente</a><?php endif; ?>
                <?php if ($page < $totalPages): ?><a href="<?= $escape($pageUrl($page + 1)) ?>">Page suivante</a><?php endif; ?>
            </nav>
        </main>
    </div>
</div>
</body>
</html>
