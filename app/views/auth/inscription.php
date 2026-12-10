<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="stylesheet" href="/css/app.css">
    <title>Inscription</title>
</head>
<body class="auth-page">
    <header class="site-header">
        <a class="brand" href="/">Cabinet dentaire</a>
        <nav aria-label="Navigation principale">
            <a href="/services">Soins</a>
            <a href="/auth/login">Connexion</a>
        </nav>
    </header>
    <main>
        <h1>Créer un compte</h1>

        <?php $errors = isset($errors) && is_array($errors) ? $errors : []; $values = isset($values) && is_array($values) ? $values : []; ?>
        <?php if (!empty($formError)): ?><p role="alert"><?= htmlspecialchars((string) $formError, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

        <form action="/auth/inscription" method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <p>
                <label for="nom">Nom</label><br>
                <input type="text" id="nom" name="nom" maxlength="50" required value="<?= htmlspecialchars((string) ($values['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" aria-invalid="<?= isset($errors['nom']) ? 'true' : 'false' ?>" <?= isset($errors['nom']) ? 'aria-describedby="nom-error"' : '' ?>>
                <?php if (isset($errors['nom'])): ?><span class="field-error" id="nom-error" role="alert"><?= htmlspecialchars((string) $errors['nom'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
            </p>

            <p>
                <label for="prenom">Prénom</label><br>
                <input type="text" id="prenom" name="prenom" maxlength="50" required value="<?= htmlspecialchars((string) ($values['prenom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" aria-invalid="<?= isset($errors['prenom']) ? 'true' : 'false' ?>" <?= isset($errors['prenom']) ? 'aria-describedby="prenom-error"' : '' ?>>
                <?php if (isset($errors['prenom'])): ?><span class="field-error" id="prenom-error" role="alert"><?= htmlspecialchars((string) $errors['prenom'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
            </p>

            <p>
                <label for="genre">Genre</label><br>
                <select id="genre" name="genre" required aria-invalid="<?= isset($errors['genre']) ? 'true' : 'false' ?>" <?= isset($errors['genre']) ? 'aria-describedby="genre-error"' : '' ?>>
                    <option value="">Sélectionnez votre genre</option>
                    <?php foreach (['homme' => 'Homme', 'femme' => 'Femme', 'autre' => 'Autre'] as $value => $label): ?>
                        <option value="<?= $value ?>" <?= ($values['genre'] ?? '') === $value ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['genre'])): ?><span class="field-error" id="genre-error" role="alert"><?= htmlspecialchars((string) $errors['genre'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
            </p>

            <p>
                <label for="date_naissance">Date de naissance</label><br>
                <input type="date" id="date_naissance" name="date_naissance" required value="<?= htmlspecialchars((string) ($values['date_naissance'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" aria-invalid="<?= isset($errors['date_naissance']) ? 'true' : 'false' ?>" <?= isset($errors['date_naissance']) ? 'aria-describedby="date-naissance-error"' : '' ?>>
                <?php if (isset($errors['date_naissance'])): ?><span class="field-error" id="date-naissance-error" role="alert"><?= htmlspecialchars((string) $errors['date_naissance'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
            </p>

            <p>
                <label for="description">Description </label><br>
                <textarea id="description" name="description" maxlength="2000" required aria-invalid="<?= isset($errors['description']) ? 'true' : 'false' ?>" <?= isset($errors['description']) ? 'aria-describedby="description-error"' : '' ?>><?= htmlspecialchars((string) ($values['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                <?php if (isset($errors['description'])): ?><span class="field-error" id="description-error" role="alert"><?= htmlspecialchars((string) $errors['description'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
            </p>

            <p>
                <label for="email">Adresse e-mail</label><br>
                <input type="email" id="email" name="email" maxlength="100" required value="<?= htmlspecialchars((string) ($values['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" aria-invalid="<?= isset($errors['email']) ? 'true' : 'false' ?>" <?= isset($errors['email']) ? 'aria-describedby="email-error"' : '' ?>>
                <?php if (isset($errors['email'])): ?><span class="field-error" id="email-error" role="alert"><?= htmlspecialchars((string) $errors['email'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
            </p>

            <p>
                <label for="mot_de_passe">Mot de passe</label><br>
                <input type="password" id="mot_de_passe" name="mot_de_passe" required aria-invalid="<?= isset($errors['mot_de_passe']) ? 'true' : 'false' ?>" <?= isset($errors['mot_de_passe']) ? 'aria-describedby="mot-de-passe-error"' : '' ?>>
                <?php if (isset($errors['mot_de_passe'])): ?><span class="field-error" id="mot-de-passe-error" role="alert"><?= htmlspecialchars((string) $errors['mot_de_passe'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
            </p>

            <button type="submit">Créer mon compte</button>
        </form>

        <p>Vous avez déjà un compte ? <a href="/auth/login">Se connecter</a></p>
    </main>
    <script src="/js/form-submit.js" defer></script>
</body>
</html>
