<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="stylesheet" href="/css/app.css">
    <title>Connexion</title>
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
        <h1>Connexion</h1>

        <?php if (!empty($loggedOut)): ?><p role="status">Vous avez été déconnecté.</p><?php endif; ?>
        <?php if (!empty($verificationPending)): ?><p role="status">Compte créé. L’envoi d’e-mail est simulé : ouvrez le lien de vérification enregistré dans <code>app/log/email-verification.log</code>, puis revenez vous connecter.</p><?php endif; ?>
        <?php if (!empty($verificationRequired)): ?><p role="alert">Vous devez vérifier votre adresse e-mail avant d’accéder à votre espace. L’envoi est simulé : après avoir demandé un nouveau lien, ouvrez-le dans <code>app/log/email-verification.log</code>. <a href="/auth/resend-verification">Renvoyer le lien</a>.</p><?php endif; ?>
        <?php if (($verificationResult ?? '') === 'success'): ?><p role="status">Votre adresse e-mail a été vérifiée. Vous pouvez maintenant vous connecter.</p><?php endif; ?>
        <?php if (($verificationResult ?? '') === 'invalid'): ?><p role="alert">Ce lien de vérification est invalide, expiré ou a déjà été utilisé. Demandez-en un nouveau, puis ouvrez le lien consigné dans <code>app/log/email-verification.log</code>.</p><?php endif; ?>
        <?php $errors = isset($errors) && is_array($errors) ? $errors : []; $values = isset($values) && is_array($values) ? $values : []; ?>

        <form action="/auth/login" method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <p>
                <label for="email">Adresse e-mail</label><br>
                <input type="email" id="email" name="email" required value="<?= htmlspecialchars((string) ($values['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" aria-invalid="<?= isset($errors['email']) ? 'true' : 'false' ?>" <?= isset($errors['email']) ? 'aria-describedby="email-error"' : '' ?>>
                <?php if (isset($errors['email'])): ?><span class="field-error" id="email-error" role="alert"><?= htmlspecialchars((string) $errors['email'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
            </p>

            <p>
                <label for="mot_de_passe">Mot de passe</label><br>
                <input type="password" id="mot_de_passe" name="mot_de_passe" required aria-invalid="<?= isset($errors['mot_de_passe']) ? 'true' : 'false' ?>" <?= isset($errors['mot_de_passe']) ? 'aria-describedby="mot-de-passe-error"' : '' ?>>
                <?php if (isset($errors['mot_de_passe'])): ?><span class="field-error" id="mot-de-passe-error" role="alert"><?= htmlspecialchars((string) $errors['mot_de_passe'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
            </p>

            <p><a href="/auth/forgot-password">Mot de passe oublié ?</a></p>

            <button type="submit">Se connecter</button>
        </form>

        <p><a href="/auth/resend-verification">Renvoyer le lien de vérification</a></p>
        <p>Vous n'avez pas encore de compte ? <a href="/auth/inscription">Créer un compte</a></p>
    </main>
    <script src="/js/form-submit.js" defer></script>
</body>
</html>
