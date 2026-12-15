# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | Hiraina |
| ETU 1 (numéro étudiant du membre 1) | 4365 |
| Membre 2 (user git) | Skywalk-08 |
| ETU 2 (numéro étudiant du membre 2) | 3901 |
| Contexte choisi (gargote, papeterie, autre) | Cabinet dentaire |
| Nom du projet | TPFlight |
| Adresse du dépôt Git | github.com/Skywalk-08/TPFlight.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [X] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [X] Tri, recherche et filtres fonctionnent côté serveur
- [X] La suppression logique (`deleted_at`) fonctionne
- [X] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [X] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé | 11/12/2026 |
| 2 | Vérification de l'adresse e-mail | Terminé | 13/12/1016 |
| 3 | Journal des actions sensibles | Terminé | 14/12/2026 |
| 4 | Historique des changements de statut des commandes | Terminé | 15/12/2026 |
| 5 | Tests de sécurité de la partie 1 | Terminé | 15/12/2026|
| 6 | Jalon de la partie 1 | Terminé | 15/12/2026 |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 11/12/2026 | ETU 1 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 11/12/2026 | ETU 1 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 11/12/2026 | ETU 1 |
| Page de saisie du nouveau mot de passe | [x] | 11/12/2026 | ETU 1 |
| Jeton à usage unique, invalidé après emploi | [x] | 11/12/2026 | ETU 1 |
| Message identique que le compte existe ou non | [x] | 11/12/2026 | ETU 1 |
| Limite du nombre de demandes par adresse ou par période | [x] | 11/12/2026 | ETU 1 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : une heure, pour limiter le temps d'utilisation d'un lien volé.
- Jeton stocké en clair ou haché, avec la raison : haché en base pour éviter qu'un accès à la base révèle un lien utilisable.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : envoi simulé dans `app/log/reset-mailbox.txt` pour les essais locaux.
- Limite des demandes : une demande par adresse toutes les 15 minutes, même pour les adresses inconnues.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

…

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [X] | 11/12/2026 | ETU 2 |
| Lien de vérification envoyé à l'inscription | [X] | 11/12/2026 | ETU 2 |
| Renvoi possible du lien | [X] | 11/12/2026 | ETU 2 |
| Accès limité tant que l'adresse n'est pas vérifiée | [X] | 13/12/2026 | ETU 2 |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [X] | 14/12/2026 | ETU 2 |
| Ancienne adresse conservée jusqu'à la confirmation | [X] | 14/12/2026 | ETU 2 |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

le client ne peut pas avoir acces a l'apllication si son adresse mail n'a pas encore été vérifié

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 13/12/2026 | ETU 1 |
| Connexions échouées enregistrées | [x] | 14/12/2026 | ETU 1 |
| Suppressions (logiques et définitives) enregistrées | [x] | 14/12/2026 | ETU 1 |
| Changements de rôle enregistrés | [ ] | … | … |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 15/12/2026 | ETU 1 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 15/12/2026 | ETU 1 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 15/12/2026 | ETU 1 |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| Échec de connexion | Repérer les tentatives suspectes. |
| Suppression d’un client ou d’un service | Garder une trace des suppressions effectuées. |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [X] | 15/12/2026 | ETU 2 |
| Enregistrement automatique à chaque changement de statut | [X] | 15/12/2026 | ETU 2 |
| Affichage chronologique dans le détail d'une commande | [X] | 15/12/2026 | ETU 2 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [X] | 15/12/2026 | ETU 2 |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| PLanifié | Confirmé | Admin, dentiste, secretaire |
| PLanifié | Annulé | client, Admin, dentiste, secretaire |
| Confimé | Terminé | Admin, dentiste, secretaire |
| Confirmé | Annulé | Admin, dentiste, secretaire |
| Confirmé | Absent | Admin, dentiste, secretaire |


---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Réussi : « Ce lien est invalide ou a expiré. » |
| Jeton de réinitialisation déjà utilisé | Refusé | Réussi : le premier usage change le mot de passe ; le lien réutilisé est refusé. |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Le contrôleur affiche le même message pour les deux cas ; essai manuel à confirmer. |
| Plusieurs demandes rapprochées | Limite appliquée | Réussi : la 2e demande à moins de 15 minutes n’a pas modifié l’horodatage ; message identique. |
| Accès au journal avec un compte non administrateur | Refus (403) | Réussi : le compte praticien reçoit HTTP 403 et « Accès réservé à l’administrateur. » |
| Changement de statut non autorisé par un utilisateur | Refus | Réussi : le praticien reçoit le refus, et le statut du rendez-vous reste inchangé. |

**Autres tests réalisés :** …

---

## Étape 6 : Jalon de la partie 1

- [X] Dépôt Git propre, avec un historique de commits lisible
- [X] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [X] `schema.sql` et `seed.sql` à jour
- [X] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Étape 1 | Codex | Ajouter la demande et le changement du mot de passe avec jeton temporaire | Vérification PHPStan ciblée ; explication à vérifier par le binôme | Lien simulé dans la boîte locale ignorée par Git ; jeton haché en base et supprimé après usage |
| Étape 2 | Kilocode | Utilisation sur protocole smtp pour l'envoye d'un mail via l'application, avec la configuration du .env | Test d'envoye du lien de verification par mail |  |
| Étape 3 | Codex |  | | |


**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | 2h | Étape1. Étape 2, débu : champ `email_verified_at`, lien de vérification envoyé à l'inscription et renvoi possible du lien. | Accès limité tant que l'adresse e-mail n'est pas vérifiée, changement d'adresse e-mail (étape 2, suite) ; étapes 3 et 4 ; tests de sécurité et jalon (étapes 5 et 6). | Aucun |
| 13/12/2026 | 2h | Étape 2, suite: accès limité tant que l'adresse e-mail n'est pas vérifiée, envoi du vrai lien de vérification par e-mail (SMTP, configuration `.env`). Étape 3, début: table `AuditLog` ajoutée au schéma. | Changement d'adresse e-mail avec nouvelle adresse vérifiée avant remplacement (étape 2, fin) ; journalisation des connexions échouées et des suppressions, puis écran `/admin/journal` (étape 3, suite) ; étapes 4, 5 et 6. | Aucun |
| 14/12/2026 | 2h | Étape 2, fin  :changement d'adresse e-mail — nouvelle adresse vérifiée avant remplacement, ancienne adresse conservée jusqu'à la confirmation. Étape 3, suite : connexions échouées enregistrées, suppressions logiques et définitives enregistrées. | Écran `/admin/journal` réservé à l'administrateur, liste paginée avec filtres, vérification qu'aucune donnée sensible n'est journalisée (étape 3, fin) ; étape 4 (historique des statuts) ; étapes 5 et 6. | Aucun |
| 15/12/2026 | 2h | Étape 3, fin : écran `/admin/journal` réservé à l'administrateur, liste paginée avec filtre par action, utilisateur et date, aucune donnée sensible (mots de passe, jetons) écrite dans le journal. Étape 4 . Étape 5. Étape 6. | | Correction d'une erreur « undefined method » dans `AuditLogModel.php` et d'une erreur dans `UtilisateurModel.php`, et résolution d'un conflit Git sur le fichier d'avancement du binôme — corrigés le jour même. |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Mot de passe oublié, Journal des actions sensibles, Tests de sécurité de la partie 1 |
| Membre 2 (ETU 2) | Vérification de l'adresse e-mail, Historique des changements de statut des commandes, Jalon de la partie 1 |

---

## Bilan de la partie 1

**Points réussis :** Mot de passe oublié, vérification de l'e-mail et journal des actions fonctionnent.

**Difficultés principales :** Configurer l'envoi d'e-mail (SMTP) et corriger des erreurs de modèles.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** Un jeton ne doit pas être en clair et doit expirer vite, sinon il peut être réutilisé par un autre.

**Points à reprendre avec l'enseignant :** Automatiser les tests de sécurité.
