<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="stylesheet" href="/css/app.css">
    <title>Réinitialiser le mot de passe</title>
</head>
<body class="auth-page">
    <header class="site-header">
        <a class="brand" href="/">Cabinet dentaire</a>
    </header>
    <main>
        <h1>Nouveau mot de passe</h1>
        <?php if ($success !== ''): ?>
            <p role="status"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p>
            <p><a href="/auth/login">Se connecter</a></p>
        <?php elseif (isset($errors['token'])): ?>
            <p role="alert"><?= htmlspecialchars($errors['token'], ENT_QUOTES, 'UTF-8') ?></p>
            <p><a href="/auth/forgot-password">Demander un nouveau lien</a></p>
        <?php else: ?>
            <?php foreach (['mot_de_passe', 'confirmation'] as $field): ?>
                <?php if (isset($errors[$field])): ?><p role="alert"><?= htmlspecialchars($errors[$field], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
            <?php endforeach; ?>
            <form action="/auth/reset-password" method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                <p>
                    <label for="mot_de_passe">Nouveau mot de passe</label><br>
                    <input type="password" id="mot_de_passe" name="mot_de_passe" minlength="8" autocomplete="new-password" required>
                </p>
                <p>
                    <label for="confirmation">Confirmer le mot de passe</label><br>
                    <input type="password" id="confirmation" name="confirmation" minlength="8" autocomplete="new-password" required>
                </p>
                <button type="submit">Changer le mot de passe</button>
            </form>
        <?php endif; ?>
    </main>
</body>
</html>
