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

        <?php if (!empty($error)): ?>
            <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form action="/auth/inscription" method="post">
            <p>
                <label for="nom">Nom</label><br>
                <input type="text" id="nom" name="nom" required>
            </p>

            <p>
                <label for="prenom">Prénom</label><br>
                <input type="text" id="prenom" name="prenom" required>
            </p>

            <p>
                <label for="prenom">Genre</label><br>
                <select id="genre" name="genre" required>
                    <option value="">Sélectionnez votre genre</option>
                    <option value="homme">Homme</option>
                    <option value="femme">Femme</option>
                    <option value="autre">Autre</option>
                </select>
            </p>

            <p>
                <label for="date_naissance">Date de naissance</label><br>
                <input type="date" id="date_naissance" name="date_naissance" required>
            </p>

            <p>
                <label for="description">Description </label><br>
                <textarea id="description" name="description"></textarea>
            </p>

            <p>
                <label for="email">Adresse e-mail</label><br>
                <input type="email" id="email" name="email"  required>
            </p>

            <p>
                <label for="mot_de_passe">Mot de passe</label><br>
                <input type="password" id="mot_de_passe" name="mot_de_passe" required>
            </p>

            <button type="submit">Créer mon compte</button>
        </form>

        <p>Vous avez déjà un compte ? <a href="/auth/login">Se connecter</a></p>
    </main>
</body>
</html>
