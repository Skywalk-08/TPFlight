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

        <?php 
        $errors = isset($errors) && is_array($errors) ? $errors : [];
        $values = isset($values) && is_array($values) ? $values : [];
        
        // Messages globaux
        $messages = [];
        if (!empty($loggedOut)) {
            $messages[] = ['type' => 'success', 'text' => 'Vous avez été déconnecté.'];
        }
        if (!empty($verificationPending)) {
            $messages[] = ['type' => 'info', 'text' => 'Votre compte a été créé. Un email de vérification a été envoyé à votre adresse. Vérifiez votre boîte de réception (et les spams), puis revenez vous connecter.'];
        }
        if (!empty($verificationRequired)) {
            $messages[] = ['type' => 'warning', 'text' => 'Vous devez vérifier votre adresse e-mail avant d\'accéder à votre espace. <a href="/auth/resend-verification">Renvoyer le lien de vérification</a>.'];
        }
        if (($verificationResult ?? '') === 'success') {
            $messages[] = ['type' => 'success', 'text' => 'Votre adresse e-mail a été vérifiée avec succès. Vous pouvez maintenant vous connecter.'];
        }
        if (($verificationResult ?? '') === 'invalid') {
            $messages[] = ['type' => 'error', 'text' => 'Ce lien de vérification est invalide, expiré ou a déjà été utilisé. <a href="/auth/resend-verification">Demandez-en un nouveau</a>.'];
        }
        ?>
        
        <?php foreach ($messages as $msg): ?>
            <div class="auth-message auth-message--<?= $msg['type'] ?>" role="<?= $msg['type'] === 'error' ? 'alert' : 'status' ?>">
                <span class="auth-message__icon" aria-hidden="true">
                    <?php if ($msg['type'] === 'success'): ?>
                    <?php elseif ($msg['type'] === 'error'): ?>
                    <?php elseif ($msg['type'] === 'warning'): ?>
                    <?php else: ?>ℹ<?php endif; ?>
                </span>
                <div class="auth-message__content"><?= $msg['text'] ?></div>
            </div>
        <?php endforeach; ?>

        <form action="/auth/login" method="post" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            
            <p>
                <label for="email">Adresse e-mail</label>
                <input type="email" id="email" name="email" required autocomplete="email" value="<?= htmlspecialchars((string) ($values['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" aria-invalid="<?= isset($errors['email']) ? 'true' : 'false' ?>" <?= isset($errors['email']) ? 'aria-describedby="email-error"' : '' ?>>
                <?php if (isset($errors['email'])): ?><span class="field-error" id="email-error" role="alert"><?= htmlspecialchars((string) $errors['email'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
            </p>

           <div class="form-group">
                <label for="mot_de_passe">Mot de passe</label>
                
                <div class="password-field">
                    <input type="password" id="mot_de_passe" name="mot_de_passe" required autocomplete="current-password" aria-invalid="<?= isset($errors['mot_de_passe']) ? 'true' : 'false' ?>" <?= isset($errors['mot_de_passe']) ? 'aria-describedby="mot-de-passe-error"' : '' ?>>
                    <button type="button" class="password-toggle" aria-label="Afficher le mot de passe" aria-pressed="false" data-target="mot_de_passe">
                        <svg class="password-toggle__icon--hide" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                        <svg class="password-toggle__icon--show" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display:none"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                    </button>
                </div>
                <?php if (isset($errors['mot_de_passe'])): ?><span class="field-error" id="mot-de-passe-error" role="alert"><?= htmlspecialchars((string) $errors['mot_de_passe'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                </div>

            <p><a href="/auth/forgot-password">Mot de passe oublié ?</a></p>

            <button type="submit">Se connecter</button>
        </form>

        <p><a href="/auth/resend-verification">Renvoyer le lien de vérification</a></p>
        <p>Vous n'avez pas encore de compte ? <a href="/auth/inscription">Créer un compte</a></p>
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
