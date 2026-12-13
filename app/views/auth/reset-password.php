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

        <?php 
        $errors = isset($errors) && is_array($errors) ? $errors : [];
        $success = isset($success) ? $success : '';
        $token = isset($token) ? $token : '';
        ?>
        
        <?php if ($success !== ''): ?>
            <div class="auth-message auth-message--success" role="status">
                <span class="auth-message__icon" aria-hidden="true">✓</span>
                <div class="auth-message__content"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
            </div>
            <p><a href="/auth/login">Se connecter</a></p>
        <?php elseif (isset($errors['token'])): ?>
            <div class="auth-message auth-message--error" role="alert">
                <span class="auth-message__icon" aria-hidden="true">✕</span>
                <div class="auth-message__content"><?= htmlspecialchars($errors['token'], ENT_QUOTES, 'UTF-8') ?></div>
            </div>
            <p><a href="/auth/forgot-password">Demander un nouveau lien</a></p>
        <?php else: ?>
            <?php foreach (['mot_de_passe', 'confirmation'] as $field): ?>
                <?php if (isset($errors[$field])): ?>
                    <div class="auth-message auth-message--error" role="alert">
                        <span class="auth-message__icon" aria-hidden="true">✕</span>
                        <div class="auth-message__content"><?= htmlspecialchars($errors[$field], ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
            <form action="/auth/reset-password" method="post" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                <p>
                    <label for="mot_de_passe">Nouveau mot de passe</label>
                    <div class="password-field">
                        <input type="password" id="mot_de_passe" name="mot_de_passe" minlength="8" autocomplete="new-password" required aria-invalid="<?= isset($errors['mot_de_passe']) ? 'true' : 'false' ?>" <?= isset($errors['mot_de_passe']) ? 'aria-describedby="mot-de-passe-error"' : '' ?>>
                        <button type="button" class="password-toggle" aria-label="Afficher le mot de passe" aria-pressed="false" data-target="mot_de_passe">
                            <svg class="password-toggle__icon--hide" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                            <svg class="password-toggle__icon--show" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display:none"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                        </button>
                    </div>
                    <?php if (isset($errors['mot_de_passe'])): ?><span class="field-error" id="mot-de-passe-error" role="alert"><?= htmlspecialchars($errors['mot_de_passe'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                </p>
                <p>
                    <label for="confirmation">Confirmer le mot de passe</label>
                    <div class="password-field">
                        <input type="password" id="confirmation" name="confirmation" minlength="8" autocomplete="new-password" required aria-invalid="<?= isset($errors['confirmation']) ? 'true' : 'false' ?>" <?= isset($errors['confirmation']) ? 'aria-describedby="confirmation-error"' : '' ?>>
                        <button type="button" class="password-toggle" aria-label="Afficher le mot de passe" aria-pressed="false" data-target="confirmation">
                            <svg class="password-toggle__icon--hide" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                            <svg class="password-toggle__icon--show" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display:none"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                        </button>
                    </div>
                    <?php if (isset($errors['confirmation'])): ?><span class="field-error" id="confirmation-error" role="alert"><?= htmlspecialchars($errors['confirmation'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                </p>
                <button type="submit">Changer le mot de passe</button>
            </form>
        <?php endif; ?>
    </main>
    <script src="/js/form-submit.js" defer></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.password-toggle').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var targetId = this.getAttribute('data-target');
                var input = document.getElementById(targetId);
                var isHidden = input.type === 'password';
                input.type = isHidden ? 'text' : 'password';
                this.setAttribute('aria-pressed', isHidden);
                this.setAttribute('aria-label', isHidden ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
                this.querySelector('.password-toggle__icon--hide').style.display = isHidden ? 'none' : 'block';
                this.querySelector('.password-toggle__icon--show').style.display = isHidden ? 'block' : 'none';
            });
        });
    });
    </script>
</body>
</html>
