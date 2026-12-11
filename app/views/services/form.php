<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="stylesheet" href="/css/app.css">
    <title><?= $service === null ? 'Créer un service' : 'Modifier un service' ?></title>
</head>
<body class="app-page">
    <div class="app-layout">
        <?php require __DIR__ . '/../partials/sidebar.php'; ?>
        <div class="app-main">
            <header class="app-topbar"><span>Gestion des services</span><span class="topbar-caption">Catalogue des soins</span></header>
    <main class="page-content">
        <?php
        $breadcrumbs = [
            ['label' => 'Tableau de bord', 'href' => $dashboardPaths[$sidebarRole] ?? '/'],
            ['label' => 'Services', 'href' => '/services'],
        ];
        if ($service !== null) {
            $breadcrumbs[] = ['label' => (string) $service->libelle, 'href' => '/services/' . (int) $service->id];
            $breadcrumbs[] = ['label' => 'Modifier', 'href' => null];
        } else {
            $breadcrumbs[] = ['label' => 'Créer un service', 'href' => null];
        }
        require __DIR__ . '/../partials/breadcrumb.php';
        ?>
        <p><a href="/services">← Retour à la liste des services</a></p>
        <h1><?= $service === null ? 'Créer un service' : 'Modifier un service' ?></h1>

        <?php $errors = isset($errors) && is_array($errors) ? $errors : []; ?>
        <?php if (!empty($formError)): ?><p role="alert"><?= htmlspecialchars((string) $formError, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

        <form method="post" action="<?= $service === null ? '/services/new' : '/services/' . (int) $service->id . '/edit' ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <p>
                <label for="libelle">Nom du service</label><br>
                <input type="text" id="libelle" name="libelle" maxlength="50" required value="<?= htmlspecialchars($values['libelle'], ENT_QUOTES, 'UTF-8') ?>" aria-invalid="<?= isset($errors['libelle']) ? 'true' : 'false' ?>" <?= isset($errors['libelle']) ? 'aria-describedby="libelle-error"' : '' ?>>
                <?php if (isset($errors['libelle'])): ?><span class="field-error" id="libelle-error" role="alert"><?= htmlspecialchars((string) $errors['libelle'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
            </p>

            <p>
                <label for="prix">Prix (Ar)</label><br>
                <input type="number" id="prix" name="prix" min="0" step="100" required value="<?= htmlspecialchars($values['prix'], ENT_QUOTES, 'UTF-8') ?>" aria-invalid="<?= isset($errors['prix']) ? 'true' : 'false' ?>" <?= isset($errors['prix']) ? 'aria-describedby="prix-error"' : '' ?>>
                <?php if (isset($errors['prix'])): ?><span class="field-error" id="prix-error" role="alert"><?= htmlspecialchars((string) $errors['prix'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
            </p>

            <p>
                <label for="categorie_id">Catégorie</label><br>
                <select id="categorie_id" name="categorie_id" required aria-invalid="<?= isset($errors['categorie_id']) ? 'true' : 'false' ?>" <?= isset($errors['categorie_id']) ? 'aria-describedby="categorie-error"' : '' ?>>
                    <option value="">Choisir une catégorie</option>
                    <?php foreach ($categories as $categorie): ?>
                        <option value="<?= (int) $categorie->id ?>" <?= $values['categorie_id'] === (string) $categorie->id ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string) $categorie->libelle, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['categorie_id'])): ?><span class="field-error" id="categorie-error" role="alert"><?= htmlspecialchars((string) $errors['categorie_id'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
            </p>

            <button type="submit"><?= $service === null ? 'Créer' : 'Enregistrer' ?></button>
        </form>
    </main>
    <script src="/js/form-submit.js" defer></script>
        </div>
    </div>
</body>
</html>
