<?php

declare(strict_types=1);

$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$code = isset($code) ? (int) $code : 404;
$title = isset($title) && is_string($title) && $title !== '' ? $title : 'Page introuvable';
$message = isset($message) && is_string($message) && $message !== ''
    ? $message
    : 'La page demandée n’existe pas ou n’est plus accessible.';
$homeUrl = isset($homeUrl) && is_string($homeUrl) && $homeUrl !== '' ? $homeUrl : '/';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="stylesheet" href="/css/app.css">
    <title><?= $escape($title) ?></title>
</head>
<body class="auth-page">
    <main>
        <p class="eyebrow">Erreur <?= $escape((string) $code) ?></p>
        <h1><?= $escape($title) ?></h1>
        <p role="alert"><?= $escape($message) ?></p>
        <p><a class="button-link" href="<?= $escape($homeUrl) ?>">Retour à l’accueil</a></p>
    </main>
</body>
</html>
