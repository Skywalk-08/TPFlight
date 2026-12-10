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

        <?php if (!empty($error)): ?>
            <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form action="/auth/login" method="post">
            <p>
                <label for="email">Adresse e-mail</label><br>
                <input type="email" id="email" name="email"  required>
            </p>

            <p>
                <label for="mot_de_passe">Mot de passe</label><br>
                <input type="password" id="mot_de_passe" name="mot_de_passe"  required>
            </p>

            <button type="submit">Se connecter</button>
        </form>

        <p>Vous n'avez pas encore de compte ? <a href="/auth/inscription">Créer un compte</a></p>
    </main>
</body>
</html>
