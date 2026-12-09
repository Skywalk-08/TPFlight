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
        <?php if ($deleted): ?><p role="status">Le service a été supprimé.</p><?php endif; ?>
        <?php if ($deleteError): ?><p role="alert">Ce service est utilisé par un ou plusieurs rendez-vous et ne peut pas être supprimé.</p><?php endif; ?>

        <?php if (empty($services)): ?>
            <p>Aucun service n’est disponible pour le moment.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table>
                    <caption class="sr-only">Catalogue des services dentaires</caption>
                    <thead>
                        <tr>
                            <th scope="col">Catégorie</th>
                            <th scope="col">Service</th>
                            <th scope="col">Prix</th>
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
