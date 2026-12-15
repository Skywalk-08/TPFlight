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
| Contexte choisi (gargote, papeterie, autre) | cabinet dentaire |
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

**Points de la partie 1 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminé | 15/12/2026 |
| 2 | Alertes du tableau de bord | Bloqué | … |
| 3 | Préférences de l'utilisateur | Terminé | 15/12/2026  |
| 4 | Gestion de la perte de connexion | Terminé | 15/12/2026 |
| 5 | Contrôle qualité final | En cours | … |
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

La suppression logique ne touche pas aux données liées : un client supprimé conserve ses rendez-vous (liés par client_id), et un service supprimé conserve ses détails de rendez-vous (rendez_vous_details) la  restauration remet simplement deleted_at à NULL sans recréer ni modifier les données liées

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

il ne faut pas vider la corbeille automatiquement car elle sert de sécurité pour permettre une restauration en cas d'erreur humaine un vidage automatique pourrait supprimer des données que l'utilisateur voulait encore récupérer la suppression définitive reste une action manuelle et explicite de l'administrateur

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

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : …
- Critère d'une commande en retard : …

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
…
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [X] | ETU 1 | 15/12/2026 |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [X] | ETU 1 | 15/12/2026 |
| Activation et désactivation des notifications | [X] | ETU 1 | 15/12/2026 |
| Préférences enregistrées côté serveur | [X] | ETU 1 | 15/12/2026 |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [X] | ETU 1 | 15/12/2026 |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

…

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
 Tester l'application en coupant le réseau, ça afiche un message d'erreur
 ce message s'enleve une fois la connexion au réseau rétablie

---

## Étape 5 : Contrôle qualité final

- [ ] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [ ] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [ ] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [ ] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [ ] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** …

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [ ] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [ ] Vérifier une adresse e-mail à l'inscription
- [ ] Changer le statut d'une commande et consulter son historique
- [ ] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [ ] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [ ] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [ ] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| … | … | … | … | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan final du projet

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** …

**Points à reprendre avec l'enseignant :** …
