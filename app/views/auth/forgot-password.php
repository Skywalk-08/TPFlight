<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="stylesheet" href="/css/app.css">
    <title>Mot de passe oublié</title>
</head>
<body class="auth-page">
    <header class="site-header">
        <a class="brand" href="/">Cabinet dentaire</a>
    </header>
    <main>
        <h1>Mot de passe oublié</h1>

        <?php 
        $errors = isset($errors) && is_array($errors) ? $errors : [];
        $message = isset($message) ? $message : '';
        ?>
        
        <?php if ($message !== ''): ?>
            <div class="auth-message auth-message--success" role="status">
                <span class="auth-message__icon" aria-hidden="true">✓</span>
                <div class="auth-message__content"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
            </div>
        <?php endif; ?>
        
        <?php if (isset($errors['email'])): ?>
            <div class="auth-message auth-message--error" role="alert">
                <span class="auth-message__icon" aria-hidden="true">✕</span>
                <div class="auth-message__content"><?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></div>
            </div>
        <?php endif; ?>

        <form action="/auth/forgot-password" method="post" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <p>
                <label for="email">Adresse e-mail</label>
                <input type="email" id="email" name="email" required autocomplete="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" aria-invalid="<?= isset($errors['email']) ? 'true' : 'false' ?>" <?= isset($errors['email']) ? 'aria-describedby="email-error"' : '' ?>>
                <?php if (isset($errors['email'])): ?><span class="field-error" id="email-error" role="alert"><?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
            </p>
            <button type="submit">Envoyer le lien de réinitialisation</button>
        </form>
        <p><a href="/auth/login">Retour à la connexion</a></p>
    </main>
    <script src="/js/form-submit.js" defer></script>
</body>
</html>

