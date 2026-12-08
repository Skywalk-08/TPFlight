<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Services dentaires</title>
</head>
<body>
    <main>
        <h1>Services dentaires</h1>
        <p><a href="/services/new">Créer un service</a></p>

        <?php if (empty($services)): ?>
            <p>Aucun service n’est disponible pour le moment.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th scope="col">Catégorie</th>
                        <th scope="col">Service</th>
                        <th scope="col">Prix</th>
                        <th scope="col">Détail</th>
                        <th scope="col">Modification</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($services as $service): ?>
                    <tr>
                        <td><?= htmlspecialchars((string) $service->categorie_libelle, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $service->libelle, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= number_format((float) $service->prix, 0, ',', ' ') ?> Ar</td>
                        <td><a href="/services/<?= (int) $service->id ?>">Voir le détail</a></td>
                        <td><a href="/services/<?= (int) $service->id ?>/edit">Modifier</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </main>
</body>
</html>
