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
        <h1>Renvoyer le lien de vérification</h1>
        <p class="auth-intro">Indiquez l'adresse e-mail utilisée lors de votre inscription.</p>
        <p class="auth-intro">Un email de vérification sera envoyé à cette adresse. Vérifiez votre boîte de réception (et les spams).</p>

        <?php 
        $errors = isset($errors) && is_array($errors) ? $errors : [];
        $values = isset($values) && is_array($values) ? $values : [];
        $message = isset($message) ? $message : '';
        ?>
        
        <?php if ($message !== ''): ?>
            <div class="auth-message auth-message--success" role="status">
                <span class="auth-message__icon" aria-hidden="true">✓</span>
                <div class="auth-message__content"><?= htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8') ?></div>
            </div>
        <?php endif; ?>

        <form action="/auth/resend-verification" method="post" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <p>
                <label for="email">Adresse e-mail</label>
                <input type="email" id="email" name="email" maxlength="100" required autocomplete="email" value="<?= htmlspecialchars((string) ($values['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" aria-invalid="<?= isset($errors['email']) ? 'true' : 'false' ?>" <?= isset($errors['email']) ? 'aria-describedby="email-error"' : '' ?>>
                <?php if (isset($errors['email'])): ?><span class="field-error" id="email-error" role="alert"><?= htmlspecialchars((string) $errors['email'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
            </p>
            <button type="submit">Renvoyer le lien</button>
        </form>

        <p><a href="/auth/login">Retour à la connexion</a></p>
    </main>
    <script src="/js/form-submit.js" defer></script>
</body>
</html>
