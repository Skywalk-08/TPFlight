<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="stylesheet" href="/css/app.css">
    <title>Détail du service</title>
</head>
<body class="app-page">
    <div class="app-layout">
        <?php require __DIR__ . '/../partials/sidebar.php'; ?>
        <div class="app-main">
            <header class="app-topbar"><span>Détail du service</span><span class="topbar-caption">Catalogue des soins</span></header>
    <main class="page-content">
        <?php
        $breadcrumbs = [
            ['label' => 'Tableau de bord', 'href' => $dashboardPaths[$sidebarRole] ?? '/'],
            ['label' => 'Services', 'href' => '/services'],
            ['label' => (string) $service->libelle, 'href' => null],
        ];
        require __DIR__ . '/../partials/breadcrumb.php';
        ?>
        <p><a href="/services">← Retour à la liste des services</a></p>
        <?php if ($canWrite): ?>
            <p><a href="/services/<?= (int) $service->id ?>/edit">Modifier ce service</a></p>
            <form method="post" action="/services/<?= (int) $service->id ?>/delete" onsubmit="return confirm('Voulez-vous vraiment supprimer ce service ?');">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit">Supprimer ce service</button>
            </form>
        <?php endif; ?>
        <h1><?= htmlspecialchars((string) $service->libelle, ENT_QUOTES, 'UTF-8') ?></h1>

        <dl>
            <dt>Catégorie</dt>
            <dd><?= htmlspecialchars((string) $service->categorie_libelle, ENT_QUOTES, 'UTF-8') ?></dd>

            <dt>Description de la catégorie</dt>
            <dd><?= htmlspecialchars((string) ($service->categorie_description ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>

            <dt>Prix</dt>
            <dd><?= number_format((float) $service->prix, 0, ',', ' ') ?> Ar</dd>
        </dl>
    </main>
    <script src="/js/form-submit.js" defer></script>
        </div>
    </div>
</body>
</html>
