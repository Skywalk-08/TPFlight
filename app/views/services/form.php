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
        <p><a href="/services">Retour à la liste des services</a></p>
        <h1><?= $service === null ? 'Créer un service' : 'Modifier un service' ?></h1>

        <?php if ($error !== null): ?>
            <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form method="post" action="<?= $service === null ? '/services/new' : '/services/' . (int) $service->id . '/edit' ?>">
            <p>
                <label for="libelle">Nom du service</label><br>
                <input type="text" id="libelle" name="libelle" maxlength="50" required value="<?= htmlspecialchars($values['libelle'], ENT_QUOTES, 'UTF-8') ?>">
            </p>

            <p>
                <label for="prix">Prix (Ar)</label><br>
                <input type="number" id="prix" name="prix" min="0" step="100" required value="<?= htmlspecialchars($values['prix'], ENT_QUOTES, 'UTF-8') ?>">
            </p>

            <p>
                <label for="categorie_id">Catégorie</label><br>
                <select id="categorie_id" name="categorie_id" required>
                    <option value="">Choisir une catégorie</option>
                    <?php foreach ($categories as $categorie): ?>
                        <option value="<?= (int) $categorie->id ?>" <?= $values['categorie_id'] === (string) $categorie->id ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string) $categorie->libelle, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </p>

            <button type="submit"><?= $service === null ? 'Créer' : 'Enregistrer' ?></button>
        </form>
    </main>
        </div>
    </div>
</body>
</html>
