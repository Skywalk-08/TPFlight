<?php
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="stylesheet" href="/css/app.css">
    <title>Modifier <?= $escape($client['prenom'] . ' ' . $client['nom']) ?></title>
</head>
<body class="app-page">
    <div class="app-layout">
        <?php require __DIR__ . '/../partials/sidebar.php'; ?>
        <div class="app-main">
            <header class="app-topbar"><span>Modifier un client</span><span class="topbar-caption">Gestion des clients</span></header>
    <main class="page-content">
        <?php
        $dashboardPaths = [
            'admin' => '/admin/dashboard',
            'secretaire' => '/secretaire/dashboard',
            'praticien' => '/praticien/dashboard',
            'client' => '/clients/dashboard',
        ];
        $roleKey = isset($sidebarRole) && is_string($sidebarRole) ? $sidebarRole : 'client';
        $breadcrumbs = [
            ['label' => 'Tableau de bord', 'href' => $dashboardPaths[$roleKey] ?? '/clients/dashboard'],
        ];
        if ($roleKey !== 'client') {
            $breadcrumbs[] = ['label' => 'Clients', 'href' => '/clients'];
        }
        $breadcrumbs[] = ['label' => $client['prenom'] . ' ' . $client['nom'], 'href' => '/clients/' . (int) $client['id']];
        $breadcrumbs[] = ['label' => 'Modifier', 'href' => null];
        require __DIR__ . '/../partials/breadcrumb.php';
        ?>
        <p><a href="/clients">← Retour à la liste des clients</a></p>
        <h1>Modifier <?= $escape($client['prenom'] . ' ' . $client['nom']) ?></h1>

        <?php if (!empty($formError)): ?><p role="alert"><?= $escape($formError) ?></p><?php endif; ?>
        <?php $errors = isset($errors) && is_array($errors) ? $errors : []; ?>

        <form method="post" action="/clients/<?= (int) $client['id'] ?>/edit">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken ?? '') ?>">
            <fieldset>
                <legend>Informations du compte</legend>

                <p>
                    <label for="nom">Nom</label><br>
                    <input type="text" id="nom" name="nom" maxlength="50" required value="<?= $escape($old['nom']) ?>" aria-invalid="<?= isset($errors['nom']) ? 'true' : 'false' ?>" <?= isset($errors['nom']) ? 'aria-describedby="nom-error"' : '' ?>>
                    <?php if (isset($errors['nom'])): ?><span class="field-error" id="nom-error" role="alert"><?= $escape($errors['nom']) ?></span><?php endif; ?>
                </p>

                <p>
                    <label for="prenom">Prénom</label><br>
                    <input type="text" id="prenom" name="prenom" maxlength="50" required value="<?= $escape($old['prenom']) ?>" aria-invalid="<?= isset($errors['prenom']) ? 'true' : 'false' ?>" <?= isset($errors['prenom']) ? 'aria-describedby="prenom-error"' : '' ?>>
                    <?php if (isset($errors['prenom'])): ?><span class="field-error" id="prenom-error" role="alert"><?= $escape($errors['prenom']) ?></span><?php endif; ?>
                </p>

                <p>
                    <label for="email">Adresse e-mail</label><br>
                    <input type="email" id="email" name="email" maxlength="100" required value="<?= $escape($old['email']) ?>" aria-invalid="<?= isset($errors['email']) ? 'true' : 'false' ?>" <?= isset($errors['email']) ? 'aria-describedby="email-error"' : '' ?>>
                    <?php if (isset($errors['email'])): ?><span class="field-error" id="email-error" role="alert"><?= $escape($errors['email']) ?></span><?php endif; ?>
                </p>
            </fieldset>

            <fieldset>
                <legend>Fiche client</legend>

                <p>
                    <label for="genre">Genre</label><br>
                    <select id="genre" name="genre" required aria-invalid="<?= isset($errors['genre']) ? 'true' : 'false' ?>" <?= isset($errors['genre']) ? 'aria-describedby="genre-error"' : '' ?>>
                        <option value="">Choisir un genre</option>
                        <?php foreach (['Homme', 'Femme', 'Autre'] as $genre): ?>
                            <option value="<?= $escape($genre) ?>" <?= $old['genre'] === $genre ? 'selected' : '' ?>><?= $escape($genre) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['genre'])): ?><span class="field-error" id="genre-error" role="alert"><?= $escape($errors['genre']) ?></span><?php endif; ?>
                </p>

                <p>
                    <label for="date_naissance">Date de naissance</label><br>
                    <input type="date" id="date_naissance" name="date_naissance" required value="<?= $escape($old['date_naissance']) ?>" aria-invalid="<?= isset($errors['date_naissance']) ? 'true' : 'false' ?>" <?= isset($errors['date_naissance']) ? 'aria-describedby="date-naissance-error"' : '' ?>>
                    <?php if (isset($errors['date_naissance'])): ?><span class="field-error" id="date-naissance-error" role="alert"><?= $escape($errors['date_naissance']) ?></span><?php endif; ?>
                </p>

                <p>
                    <label for="description">Description</label><br>
                    <textarea id="description" name="description" maxlength="2000" rows="5" aria-invalid="<?= isset($errors['description']) ? 'true' : 'false' ?>" <?= isset($errors['description']) ? 'aria-describedby="description-error"' : '' ?>><?= $escape($old['description']) ?></textarea>
                    <?php if (isset($errors['description'])): ?><span class="field-error" id="description-error" role="alert"><?= $escape($errors['description']) ?></span><?php endif; ?>
                </p>
            </fieldset>

            <button type="submit">Enregistrer les modifications</button>
        </form>
    </main>
    <script src="/js/form-submit.js" defer></script>
        </div>
    </div>
</body>
</html>
