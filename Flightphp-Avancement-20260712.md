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
| 4 | Cahier des charges lu et note de recherche commencée | En cours | … |
| 5 | Modèle de données et base SQLite | En cours | … |
| 6 | Première entité de bout en bout (clients) | À faire | … |
| 7 | Authentification et rôles | À faire | … |
| 8 | Maquettes et retours visuels | À faire | … |
| 9 | Jalon de fin de séance | À faire | … |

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
- [ ] Réponses aux pistes de recherche commencées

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
| … | … | … |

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
| Liste | [ ] | … | … |
| Pagination | [ ] | … | … |
| Détail | [ ] | … | … |
| Page 404 pour un identifiant inexistant | [ ] | … | … |
| Formulaire de création avec validation côté serveur | [ ] | … | … |
| Modification | [ ] | … | … |
| Suppression avec confirmation | [ ] | … | … |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

…

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [ ] | … | … |
| Connexion avec mot de passe haché | [ ] | … | … |
| Déconnexion | [ ] | … | … |
| Protection des pages selon le rôle | [ ] | … | … |
| Contrôle des droits sur chaque route | [ ] | … | … |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

…

---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [ ] Messages de succès et d'erreur présents
- [ ] État « liste vide » présent
- [ ] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …

---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` expliquant comment installer et lancer le projet
- [ ] Base SQLite créée par script
- [ ] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | … |
| Membre 2 | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …

Liste 
Pagination 
Détail
Page 404 pour un identifiant inexistant 
Formulaire de création avec validation côté serveur 
Modification 
Suppression avec confirmation 
