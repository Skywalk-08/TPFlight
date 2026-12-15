# Cabinet dentaire — FlightPHP

Application web de gestion d’un cabinet dentaire, construite avec FlightPHP et SQLite. Elle propose l’inscription et la connexion des clients, un espace client personnel ainsi qu’une liste et des fiches clients réservées au personnel.

## Prérequis

- PHP 8.1 ou plus récent
- Composer
- L’extension PDO SQLite (`pdo_sqlite`)
- SQLite, si tu souhaites utiliser la commande `sqlite3` au lieu du script PHP ci-dessous

Vérifie les extensions PHP avec :

```bash
php -m
```

La sortie doit contenir `PDO` et `pdo_sqlite`.

## Installation

Depuis la racine du projet :

```bash
composer install
cp app/config/config_sample.php app/config/config.php
cp .env.example .env
```

Les deux dernières commandes ne sont nécessaires que si `app/config/config.php` et `.env` n’existent pas encore. Elles créent la configuration locale, ignorée par Git.

La configuration par défaut utilise SQLite et crée le fichier `database.sqlite` à la racine du projet. Pour initialiser la base avec le schéma et les données de démonstration, exécute une seule fois :

```bash
php <<'PHP'
<?php
$pdo = new PDO('sqlite:' . __DIR__ . '/database.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

foreach (['migrations/schema.sql', 'migrations/seed.sql'] as $file) {
    $sql = file_get_contents(__DIR__ . '/' . $file);
    if ($sql === false) {
        throw new RuntimeException('Fichier SQL introuvable : ' . $file);
    }
    $pdo->exec($sql);
}

echo "Base SQLite initialisée.\n";
PHP
```

Les fichiers `schema.sql` et `seed.sql` sont des scripts d’initialisation. Ils ne sont pas des migrations Runway horodatées ; ne relance pas ce script sur une base déjà initialisée.

En développement, l’inscription et le renvoi du lien écrivent le lien de vérification dans `app/log/email-verification.log` au lieu d’envoyer un e-mail. Ce fichier est ignoré par Git. Le jeton est stocké haché, expire après 24 heures et ne peut servir qu’une fois. Le renvoi est limité à une demande par minute et affiche toujours le même résultat pour éviter de révéler si une adresse est inscrite. Les clients ne peuvent pas accéder à leur espace ni se connecter tant que leur adresse n’est pas vérifiée ; une nouvelle adresse saisie dans le profil doit également être vérifiée. Configure `APP_URL` dans `.env` avec l’URL publique de l’application (par défaut `http://localhost:8000`) ; utilise HTTPS hors de `localhost`. Après avoir récupéré une migration sur une base déjà créée, applique-la avec `php runway migrate`.

## Lancer l’application

```bash
php -S localhost:8000 -t public public/index.php
```

Ouvre ensuite [http://localhost:8000](http://localhost:8000). Pour arrêter le serveur, utilise `Ctrl+C` dans le terminal.

## Connexion de démonstration

Les comptes créés par `migrations/seed.sql` utilisent le mot de passe `password` :

| Rôle | Adresse e-mail | Mot de passe |
|---|---|---|
| Client | `windy.adriane@gmail.com` | WinAdr123.|
| Dentiste | praticien@cabinet.mg | Praticien123! | 
| Secretaire | secretaire@cabinet.mg | Secret123!| 
| Admin | admin.local@dentexemple.test | 458ce18eb390c36193110f7e | 

Vérification d'email avant l'accés aux pages
FLow : vérifier l'email -> log/ en local -> lien dans le fichier log -> email vérifié -> accés aux pages

## Pages et droits d’accès

| Adresse | Accès |
|---|---|
| `/` ou `/auth/login` | Connexion |
| `/auth/inscription` | Inscription client |
| `/clients` | Le personnel voit la liste ; un client voit son propre espace |
| `/clients/dashboard` | Espace du client connecté |
| `/clients/{id}` | Le personnel peut consulter les fiches ; un client ne peut consulter que la sienne |
| `/auth/logout` | Déconnexion d’un compte connecté |

Les rôles du personnel sont `admin`, `praticien` et `secretaire`. Les routes protégées redirigent les visiteurs non connectés vers la connexion et refusent les rôles non autorisés.

## Configuration de la base

Les paramètres par défaut se trouvent dans `app/config/config.php`.

## Configuration du fichier `.env`

Copie `.env.example` vers `.env` puis adapte les valeurs :

```bash
cp .env.example .env
```

Les variables principales sont :

| Variable | Rôle | Exemple |
|---|---|---|
| `APP_ENV` | Environnement (`development`, `production`) | `development` |
| `APP_DEBUG` | Active le mode débogage | `true` |
| `FLIGHT_BASE_URL` | URL de base de l’application | `/` |
| `APP_TIMEZONE` | Fuseau horaire | `UTC` |
| `MAIL_TRANSPORT` | `log` (fichier local), `mail` ou `smtp` | `log` |
| `MAIL_SMTP_HOST` | Serveur SMTP | `smtp.gmail.com` |
| `MAIL_SMTP_PORT` | Port SMTP | `465` |
| `MAIL_SMTP_USERNAME` | Identifiant SMTP | `ton@email.com` |
| `MAIL_SMTP_PASSWORD` | Mot de passe SMTP | `********` |
| `MAIL_SMTP_ENCRYPTION` | Chiffrement SMTP (`ssl`, `tls`) | `ssl` |
| `MAIL_FROM_EMAIL` | Adresse émettrice des e-mails | `noreply@ton-domaine.com` |
| `MAIL_FROM_NAME` | Nom de l’expéditeur | `Cabinet dentaire` |
| `DB_DRIVER` | Pilote de base (`sqlite`, `mysql`, vide) | `sqlite` |
| `DB_SQLITE_PATH` | Chemin du fichier SQLite (relatif ou absolu) | `database.sqlite` |

Les variables de base de données lues depuis `.env` priment sur `app/config/config.php` quand elles sont définies et non vides.

Les variables non mappées (toutes les autres) sont ignorées par l’application. Ne mets jamais de secret en dur dans `config.php` ; utilise `.env` ou les variables d’environnement réelles en production.

## Commandes utiles

```bash
composer start       # Serveur local sur http://localhost:8000
composer test        # Tests PHPUnit
composer analyse     # Analyse PHPStan niveau 8
composer check       # Tests puis analyse statique
php runway --help    # Commandes Runway disponibles
```

## Organisation du projet

- `public/` : point d’entrée web
- `app/Controller/` : contrôleurs HTTP
- `app/Middleware/` : contrôle d’accès et middleware
- `app/Model/` : modèles ActiveRecord
- `app/views/` : pages PHP
- `app/config/` : routes, services et configuration
- `migrations/` : schéma et données de démonstration
- `tests/` : tests PHPUnit
