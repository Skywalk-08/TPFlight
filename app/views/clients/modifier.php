<?php
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="stylesheet" href="/css/app.css">
    <title>Modifier <?= $escape($client['prenom'] . ' ' . $client['nom']) ?></title>
</head>
<body class="app-page">
    <div class="app-layout">
        <?php require __DIR__ . '/../partials/sidebar.php'; ?>
        <div class="app-main">
            <header class="app-topbar"><span>Modifier un client</span><span class="topbar-caption">Gestion des clients</span></header>
    <main class="page-content">
        <p><a href="/clients">← Retour à la liste des clients</a></p>
        <h1>Modifier <?= $escape($client['prenom'] . ' ' . $client['nom']) ?></h1>

        <?php if (!empty($error)): ?>
            <p role="alert"><?= $escape($error) ?></p>
        <?php endif; ?>

        <form method="post" action="/clients/<?= (int) $client['id'] ?>/edit">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <fieldset>
                <legend>Informations du compte</legend>

                <p>
                    <label for="nom">Nom</label><br>
                    <input type="text" id="nom" name="nom" maxlength="50" required value="<?= $escape($old['nom']) ?>">
                </p>

                <p>
                    <label for="prenom">Prénom</label><br>
                    <input type="text" id="prenom" name="prenom" maxlength="50" required value="<?= $escape($old['prenom']) ?>">
                </p>

                <p>
                    <label for="email">Adresse e-mail</label><br>
                    <input type="email" id="email" name="email" maxlength="100" required value="<?= $escape($old['email']) ?>">
                </p>
            </fieldset>

            <fieldset>
                <legend>Fiche client</legend>

                <p>
                    <label for="genre">Genre</label><br>
                    <select id="genre" name="genre" required>
                        <?php foreach (['Homme', 'Femme', 'Autre'] as $genre): ?>
                            <option value="<?= $escape($genre) ?>" <?= $old['genre'] === $genre ? 'selected' : '' ?>><?= $escape($genre) ?></option>
                        <?php endforeach; ?>
                    </select>
                </p>

                <p>
                    <label for="date_naissance">Date de naissance</label><br>
                    <input type="date" id="date_naissance" name="date_naissance" required value="<?= $escape($old['date_naissance']) ?>">
                </p>

                <p>
                    <label for="description">Description</label><br>
                    <textarea id="description" name="description" maxlength="2000" rows="5"><?= $escape($old['description']) ?></textarea>
                </p>
            </fieldset>

            <button type="submit">Enregistrer les modifications</button>
        </form>
    </main>
        </div>
    </div>
</body>
</html>
