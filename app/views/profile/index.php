<?php
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$profileErrors = isset($profileErrors) && is_array($profileErrors) ? $profileErrors : [];
$passwordErrors = isset($passwordErrors) && is_array($passwordErrors) ? $passwordErrors : [];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="stylesheet" href="/css/app.css">
    <title>Mon profil</title>
</head>
<body class="app-page">
<div class="app-layout">
    <?php require __DIR__ . '/../partials/sidebar.php'; ?>
    <div class="app-main">
        <header class="app-topbar"><span>Mon profil</span><span class="topbar-caption">Paramètres du compte</span></header>
        <main class="page-content">
            <h1>Mon profil</h1>

            <?php if (is_string($successMessage) && $successMessage !== ''): ?>
                <p role="status"><?= $escape($successMessage) ?></p>
            <?php endif; ?>
            <?php if (isset($profileErrors['profile'])): ?>
                <p role="alert"><?= $escape($profileErrors['profile']) ?></p>
            <?php endif; ?>

            <section>
                <h2>Informations personnelles</h2>
                <form method="post" action="/profile">
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                    <p>
                        <label for="nom">Nom</label><br>
                        <input type="text" id="nom" name="nom" maxlength="50" required value="<?= $escape($values['nom']) ?>" aria-invalid="<?= isset($profileErrors['nom']) ? 'true' : 'false' ?>">
                        <?php if (isset($profileErrors['nom'])): ?><span role="alert"><?= $escape($profileErrors['nom']) ?></span><?php endif; ?>
                    </p>
                    <p>
                        <label for="prenom">Prénom</label><br>
                        <input type="text" id="prenom" name="prenom" maxlength="50" required value="<?= $escape($values['prenom']) ?>" aria-invalid="<?= isset($profileErrors['prenom']) ? 'true' : 'false' ?>">
                        <?php if (isset($profileErrors['prenom'])): ?><span role="alert"><?= $escape($profileErrors['prenom']) ?></span><?php endif; ?>
                    </p>
                    <p>
                        <label for="email">Adresse e-mail</label><br>
                        <input type="email" id="email" name="email" maxlength="100" required value="<?= $escape($values['email']) ?>" aria-invalid="<?= isset($profileErrors['email']) ? 'true' : 'false' ?>">
                        <?php if (isset($profileErrors['email'])): ?><span role="alert"><?= $escape($profileErrors['email']) ?></span><?php endif; ?>
                    </p>
                    <button type="submit">Enregistrer le profil</button>
                </form>
            </section>

            <section>
                <h2>Changer le mot de passe</h2>
                <?php if (isset($passwordErrors['password'])): ?>
                    <p role="alert"><?= $escape($passwordErrors['password']) ?></p>
                <?php endif; ?>
                <form method="post" action="/profile/password">
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                    <p>
                        <label for="ancien_mot_de_passe">Ancien mot de passe</label><br>
                        <input type="password" id="ancien_mot_de_passe" name="ancien_mot_de_passe" autocomplete="current-password" required aria-invalid="<?= isset($passwordErrors['ancien_mot_de_passe']) ? 'true' : 'false' ?>">
                        <?php if (isset($passwordErrors['ancien_mot_de_passe'])): ?><span role="alert"><?= $escape($passwordErrors['ancien_mot_de_passe']) ?></span><?php endif; ?>
                    </p>
                    <p>
                        <label for="nouveau_mot_de_passe">Nouveau mot de passe</label><br>
                        <input type="password" id="nouveau_mot_de_passe" name="nouveau_mot_de_passe" autocomplete="new-password" minlength="8" required aria-invalid="<?= isset($passwordErrors['nouveau_mot_de_passe']) ? 'true' : 'false' ?>">
                        <?php if (isset($passwordErrors['nouveau_mot_de_passe'])): ?><span role="alert"><?= $escape($passwordErrors['nouveau_mot_de_passe']) ?></span><?php endif; ?>
                    </p>
                    <p>
                        <label for="confirmation_mot_de_passe">Confirmer le nouveau mot de passe</label><br>
                        <input type="password" id="confirmation_mot_de_passe" name="confirmation_mot_de_passe" autocomplete="new-password" required aria-invalid="<?= isset($passwordErrors['confirmation_mot_de_passe']) ? 'true' : 'false' ?>">
                        <?php if (isset($passwordErrors['confirmation_mot_de_passe'])): ?><span role="alert"><?= $escape($passwordErrors['confirmation_mot_de_passe']) ?></span><?php endif; ?>
                    </p>
                    <button type="submit">Changer le mot de passe</button>
                </form>
            </section>
        </main>
        <script src="/js/form-submit.js" defer></script>
    </div>
</div>
</body>
</html>
