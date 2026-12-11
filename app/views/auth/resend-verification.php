<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="stylesheet" href="/css/app.css">
    <title>Renvoyer le lien de vérification</title>
</head>
<body class="auth-page">
    <header class="site-header">
        <a class="brand" href="/">Cabinet dentaire</a>
        <nav aria-label="Navigation principale">
            <a href="/services">Soins</a>
            <a href="/auth/inscription">Créer un compte</a>
        </nav>
    </header>
    <main>
        <h1>Renvoyer le lien</h1>
        <p>Indiquez l’adresse utilisée lors de votre inscription.</p>
        <p>L’envoi d’e-mail est simulé dans ce projet : après la demande, ouvrez le lien de vérification correspondant dans <code>app/log/email-verification.log</code>. Le simple fait de demander un renvoi ne vérifie pas l’adresse.</p>

        <?php $errors = isset($errors) && is_array($errors) ? $errors : []; $values = isset($values) && is_array($values) ? $values : []; ?>
        <?php if (isset($message)): ?><p role="status"><?= htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

        <form action="/auth/resend-verification" method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <p>
                <label for="email">Adresse e-mail</label><br>
                <input type="email" id="email" name="email" maxlength="100" required value="<?= htmlspecialchars((string) ($values['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" aria-invalid="<?= isset($errors['email']) ? 'true' : 'false' ?>" <?= isset($errors['email']) ? 'aria-describedby="email-error"' : '' ?>>
                <?php if (isset($errors['email'])): ?><span class="field-error" id="email-error" role="alert"><?= htmlspecialchars((string) $errors['email'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
            </p>
            <button type="submit">Renvoyer le lien</button>
        </form>

        <p><a href="/auth/login">Retour à la connexion</a></p>
    </main>
    <script src="/js/form-submit.js" defer></script>
</body>
</html>
