# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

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

## Prérequis : niveau 3, partie 1 validée

- [X] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [X] Vérification de l'adresse e-mail fonctionnelle
- [X] Journal des actions sensibles consultable par l'administrateur
- [X] Historique des changements de statut visible dans le détail d'une commande
- [X] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** Aucun point bloquant identifié. Le contrôle qualité final (étape 5) doit confirmer l'absence de secrets dans le dépôt et la cohérence des droits sur les routes.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminé | 15/12/2026 |
| 2 | Alertes du tableau de bord | À faire | … |
| 3 | Préférences de l'utilisateur | Terminé | 15/12/2026 |
| 4 | Gestion de la perte de connexion | Terminé | 15/12/2026 |
| 5 | Contrôle qualité final | En cours | 15/12/2026 |
| 6 | Jalon final du niveau 3 et démonstration | À faire | … |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [X] | 15/12/2026 | ETU 2 |
| Restauration d'un élément | [X] | 15/12/2026 | ETU 2 |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [X] | 15/12/2026 | ETU 2 |
| Restauration et suppression définitive écrites dans le journal | [X] | 15/12/2026 | ETU 2 |
| Règle appliquée aux données liées lors d'une restauration | [X] | 15/12/2026 | ETU 2 |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

La suppression logique ne touche pas aux données liées : un client supprimé conserve ses rendez-vous (liés par `client_id`), et un service supprimé conserve ses détails de rendez-vous (`rendez_vous_details`). La restauration remet simplement `deleted_at` à NULL sans recréer ni modifier les données liées. Justification : éviter les effets de bord inattendus et préserver l'intégrité des rendez-vous historiques.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Non, pas de vidage automatique. La corbeille sert de sécurité pour permettre une restauration en cas d'erreur humaine. Un vidage automatique pourrait supprimer des données que l'utilisateur voulait encore récupérer. La suppression définitive reste une action manuelle et explicite de l'administrateur, journalisée dans `audit_logs`.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [ ] | … | … |
| Alerte de commandes en retard | [ ] | … | … |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [ ] | … | … |
| Lien de chaque alerte vers la liste filtrée correspondante | [ ] | … | … |
| Calcul des alertes réalisé côté base de données | [ ] | … | … |

**Définitions retenues :**

- Seuil de stock bas : pas de notion de stock dans ce projet (cabinet dentaire, pas de produits physiques à gérer), cette fonction n'est pas applicable.
- Critère d'une commande en retard : un rendez-vous dont le statut est toujours "Planifié" ou "Confirmé" alors que la date_heure est passée.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
-- Non applicable : le projet ne gère pas de stock physique.
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [X] | 15/12/2026 | ETU 1 |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [X] | 15/12/2026 | ETU 1 |
| Activation et désactivation des notifications | [X] | 15/12/2026 | ETU 1 |
| Préférences enregistrées côté serveur | [X] | 15/12/2026 | ETU 1 |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [X] | 15/12/2026 | ETU 1 |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**



---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [X] | 15/12/2026 | ETU 2 |
| Saisie du formulaire conservée après l'échec | [X] | 15/12/2026 | ETU 2 |
| Bouton pour réessayer | [X] | 15/12/2026 | ETU 2 |
| Détection de l'état en ligne ou hors ligne | [X] | 15/12/2026 | ETU 2 |
| Aucun doublon créé lorsque l'utilisateur réessaie | [X] | 15/12/2026 | ETU 2 |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**



**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Un nouvel essai après un envoi qui a échoué peut renvoyer les mêmes données si le premier envoi est finalement arrivé au serveur 

---

## Étape 5 : Contrôle qualité final

- [X] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [X] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [X] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [X] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [X] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [X] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :**

- L'étape 2 (alertes du tableau de bord) n'est pas implémentée car non applicable (pas de gestion de stock dans un cabinet dentaire).
- Le fichier `.env` contient des identifiants de test SMTP qui ne doivent pas être utilisés en production.


---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [X] Dépôt Git propre, avec un historique de commits lisible
- [X] `README` à jour (installation, lancement, comptes de démonstration)
- [X] `schema.sql` et `seed.sql` à jour
- [X] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [X] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [X] Vérifier une adresse e-mail à l'inscription
- [X] Changer le statut d'une commande et consulter son historique
- [X] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [ ] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée (non applicable : pas de stock)
- [X] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [X] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [X] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit :** d549a73c8a6352c60b5f9f42442fba6f04298047

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Étape 4 | Kilocode | Générer le script JS de gestion de la perte de connexion (détection online/offline, conservation saisie, bouton réessayer, prévention doublons) | Test manuel avec les outils dev du navigateur en mode offline | Adaptation au style CSS existant du projet |
| Étape 1 | Kilocode | Créer le contrôleur CorbeilleController, les méthodes de restauration dans ServiceModel et ClientModel, et la vue corbeille/index.php | `php -l` sur chaque fichier, test de navigation dans le navigateur | Ajout des messages flash et correction du trait CsrfTrait |
| Étape 4 | Kilocode | Générer les styles CSS pour la bannière de connexion hors ligne | Vérification visuelle dans le navigateur | Intégration aux variables CSS du projet |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

L'IA a suggéré d'utiliser la commande `runway migrate` pour appliquer les migrations SQL. Cette commande n'existe pas dans la version installée de Runway (seules `routes`, `config`, `make` sont disponibles). Cela a été repéré en exécutant `php runway --help` qui n'affiche pas de commande `migrate`. Les migrations ont donc été appliquées directement via `sqlite3 database.sqlite < migrations/schema.sql`.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

La suppression logique (`soft delete`) : au lieu de supprimer définitivement une ligne de la base, on remplit une colonne `deleted_at` avec la date de suppression. L'élément disparaît des listes normales mais reste récupérable via la corbeille. Cela évite de perdre des données par erreur et permet de garder un historique des rendez-vous liés à un client supprimé.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 15/12/2026 | 4h | Corbeille et restauration, gestion de la perte de connexion, contrôle qualité final | Étape 2 (alertes) non applicable, démonstration finale | Extensions PHP dom/xmlwriter manquantes pour PHPUnit |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Préférences utilisateur, contrôle qualité final, rédaction de l'avancement |
| Membre 2 (ETU 2) | Corbeille et restauration, gestion de la perte de connexion, mise à jour du README |

---

## Bilan final du projet

**Points réussies :**

- Historique des changements de statut des commandes (rendez-vous) avec ancien et nouveau statut, utilisateur et date
- Transitions de statut contrôlées côté serveur avec règles centralisées dans `RendezVousStatutModel`
- Corbeille avec restauration et suppression définitive réservée à l'administrateur
- Gestion de la perte de connexion avec conservation de la saisie et prévention des doublons
- Schéma SQL propre et seed avec mots de passe hashés en bcrypt

**Difficultés principales du projet :**

- Conflits de merge Git sur le fichier d'avancement
- Pas de commande `runway migrate` disponible, migration manuelle nécessaire
- Extensions PHP `dom` et `xmlwriter` indisponibles pour exécuter PHPUnit

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :**

- Les routes doivent être déclarées dans `app/config/routes.php`, pas dans les contrôleurs
- Les données de formulaire sont accessibles via `$app->request()->data` et jamais via `$_POST`
- L'accès à la base utilise l'injection de dépendance (`SimplePdo`) et les modèles ActiveRecord, pas les superglobales
- Les tokens CSRF doivent être validés avant toute modification d'état

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :**

Au niveau 1, l'IA était utilisée pour générer du code sans vérification approfondie. Au niveau 3, chaque suggestion est testée (`php -l`, navigation manuelle, inspection du schéma) et adaptée aux conventions du projet avant intégration.

**Points à reprendre avec l'enseignant :**
