# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | Hiraina |
| ETU 1 (numéro étudiant du membre 1) | 4365 |
| Membre 2 (nom, prénom) | Skywalk-08 |
| ETU 2 (numéro étudiant du membre 2) | 3901 |
| Contexte choisi (gargote, papeterie, autre) | Cabinet dentaire |
| Nom du projet | TPFlight |
| Adresse du dépôt Git | github.com/Skywalk-08/TPFlight.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 5/12/2026 |
| 2 | Environnement installé | Terminé | 4/12/2026 |
| 3 | Premier « Hello » avec Flight | Terminé | 4/12/2026 |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 8/12/2026 |
| 5 | Modèle de données et base SQLite | Terminé | 7/12/2026 |
| 6 | Première entité de bout en bout (clients) | Terminé | 8/12/2026 |
| 7 | Authentification et rôles | Terminé | 8/12/2026 |
| 8 | Maquettes et retours visuels | Terminé | 8/12/2026 |
| 9 | Jalon de fin de séance | En cours | … |

---

## Étape 1 : Organisation du binôme

- [X] Contexte et nom du projet choisis
- [X] Dépôt Git partagé créé, les deux membres y ont accès
- [X] `.gitignore` en place (au minimum `vendor/`)
- [X] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** on a tous fais ensemble

**Difficultés rencontrées :** a l'installation du squelette flight, des dépendances non compatibles

---

## Étape 2 : Environnement

- [X] PHP installé (version : 8.2 ou +)
- [X] Composer installé (version : 2.11)
- [X] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [X] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** aucune

---

## Étape 3 : Premier « Hello » avec Flight

- [X] FlightPHP installé
- [X] Une première route répond dans le navigateur
- [X] Choix de départ : ~~minimal~~ / squelette (barrer la mention inutile)
- [X] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

navigateur envoie une requete HTTP au serveur web
le serveur transmet la requete au framework qui cherche la route correspondat à l'url et execute le code associé
le framework renvoye le resultat au serveur pour l'afficher dans le navigateur

---

## Étape 4 : Cahier des charges et note de recherche

- [X] Cahier des charges lu par les deux membres
- [X] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [X] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| consultation du site | oui |  |  | oui |
| inscription | oui |  |  | oui |
| connexion |  | oui | oui | oui |
| demande de rendez-vous | oui |  |  | oui |
| validation de rendez-vous |  | oui | oui | oui |
| consultation du planning du dentiste |  | oui | oui | oui |
| annulation du rendez-vous |  | oui | oui | oui |
| gestion de clients |  |  |  | oui |


**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Gestion des sessions et authentification | Les sessions permettent de conserver l'identité d'un utilisateur entre plusieurs requete après une connexion réussie, nous pouvons stocker son identifiant et son rôle dans la session | ancien code |
| Gestion des autorisations selon les rôles | Chaque utilisateur possède un rôle qui détermine les fonctionnalités auxquelles il peut accéder il faut vérifier les autorisations côté serveur avant d'exécuter une action ou d'afficher une page protégée | ancien code |

---

## Étape 5 : Modèle de données et base SQLite

- [X] Attributs, types, clés et contraintes définis pour chaque entité
- [X] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [X] Fichier `schema.sql` écrit
- [X] Fichier `seed.sql` avec des données de démonstration
- [X] Base SQLite créée à partir des scripts
- [X] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

Les entités sont : utilisateur, role, fiche_client, service, rendez_vous, rendez_vous_statut, historique_rendez_vous, chaque table possèdent une clé primaire
les clé etrangères relient les utilisateurs à leur role, les fiches aux clients, les rendez_vous aux clients, services aux statut, historique aux rendez_vous et statut
Des contraintes vérifient l'unicité de l'email, l'impossibilité d'associer une fiche à un role autre que 'client'
Aucune suppression logique

**Difficultés rencontrées :** 
Mise en place des contraintes sur la date de naissance et sur l'association d'une fiche à un utilisateur client

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [X] | 7/12/2026 | ETU 2 |
| Pagination | [X] | 7/12/2026 | ETU 2 |
| Détail | [X] | 7/12/2026 | ETU 2 |
| Page 404 pour un identifiant inexistant | [X] | 7/12/2026 | ETU 2 |
| Formulaire de création avec validation côté serveur | [X] | 8/12/2026 | ETU 2 |
| Modification | [X] | 8/12/2026 | ETU 1 |
| Suppression avec confirmation | [X] | 8/12/2026 | ETU 1 |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

…

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [X] | 8/12/2026 | ETU 2 |
| Connexion avec mot de passe haché | [X] | 8/12/2026 | ETU 2 |
| Déconnexion | [X] | 8/12/2026 | ETU 2 |
| Protection des pages selon le rôle | [X] | 08/12/2026 | ETU 1 |
| Contrôle des droits sur chaque route | [X] | 08/12/2026 | ETU 1 |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**
changer l'id sur /clients/id avec un id autre que celui qui est connecté, ca renvoye un code http 403 forbidden en console

---

## Étape 8 : Maquettes et retours visuels

- [X] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [X] Messages de succès et d'erreur présents
- [X] État « liste vide » présent
- [X] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** 
Police : Inter
Couleurs :
 #0A6A73 pour les actions principales, avec #0A3D45 pour le menu latéral.
Fond : #F5F9F9, 
Texte : #12303A, texte secondaire #5B7480.
Erreur en rouge #A12626, succès en vert #1B5E4B.
Planning : trois états de créneau (Libre en vert, RDV en bleu, Indisponible en gris)
Composants :
Cartes arrondies (12 px), boutons de 44 px de haut avec variante contour.
Tableaux simples avec actions texte (Voir, Modifier, Supprimer).
Tag de statut « En attente ».
Navigation : barre du haut pour visiteur et client, menu latéral pour le personnel.

---

## Étape 9 : Jalon de fin de séance

- [X] Dépôt Git propre, avec un historique de commits lisible
- [X] `README` expliquant comment installer et lancer le projet
- [X] Base SQLite créée par script
- [X] Liste des clients affichée depuis la base

**Adresse du dernier commit :** `8b75757e062d046a1e7850664622637caa781e0e`

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 7/12/2026 | 4h | modele de base de données liste clients avec pagination et page d'erreur 404 | CRUD client | reflexion sur le modele de base de données |
| 8/12/2026 | 4h | CRUD client et authentification | css des pages et adaptation de la maquette | création d'un client et protection des routes |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | CRUD clients |
| Membre 2 | liste clients et authentification |

---

## Bilan du binôme

**Points réussis :** mise en place de l’inscription, de la connexion et de la déconnexion, ainsi que de la gestion des clients.

**Difficultés principales du projet :** travail avec Git en équipe (branches, pull requests et résolution des conflits) et compréhension du code déjà écrit par le binôme.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** création de routes GET et POST, récupération et validation des données envoyées par les formulaires, requêtes préparées et accès à SQLite, gestion des sessions, hachage des mots de passe et contrôle des accès selon le rôle.

**Points à reprendre avec l'enseignant :** compréhension des fonctions existantes dans FlightPHP, résolution des conflits Git et vérification des autorisations sur les routes avec des tests de sécurité.
