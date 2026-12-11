# Suivi d'avancement du binôme : niveau 2 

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
| Contexte choisi (gargote, papeterie, autre) | cabinet dentaire |
| Nom du projet | TPFlight |
| Adresse du dépôt Git | github.com/Skywalk-08/TPFlight.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [X] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [X] Les rôles et la protection des routes fonctionnent
- [X] Les clients : liste, détail, création, modification et suppression avec confirmation
- [X] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [X] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :**  le schéma sql encore à modifier

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 8/12/2026 |
| 2 | Commandes et lignes de commande | Terminé | 9/12/2026 |
| 3 | Tri, recherche et filtres | Terminé | 10/12/2026 |
| 4 | Formulaires complets | Terminé | 10/12/2026 |
| 5 | Suppression logique et suppression définitive | Terminé | 11/12/2026 |
| 6 | Tableau de bord | Terminé | 11/12/2026 |
| 7 | Profil et paramètres | Terminé | 11/12/2026 |
| 8 | Navigation et retours à l'utilisateur | À faire | … |
| 9 | Design finalisé | Terminé | 11/12/2026 |
| 10 | Jalon final et démonstration | À faire | … |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [X] | 08/12/2026 | ETU 1 |
| Liste des produits avec leur catégorie | [X] | 08/12/2026 | ETU 1 |
| Détail d'un produit | [X] | 08/12/2026 | ETU 1 |
| Création et modification d'un produit (prix, stock, catégorie) | [X] | 08/12/2026 | ETU 1 |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [X] | 08/12/2026 | ETU 1 |


**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

…

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [X] | 8/12/2026 | ETU 2 |
| Création d'une commande avec plusieurs lignes | [X] | 9/12/2026 | ETU 2 |
| Prix unitaire copié dans la ligne (`unit_price`) | [X] | 9/12/2026 | ETU 2 |
| Total de la commande recalculé à chaque modification des lignes | [X] | 9/12/2026 | ETU 2 |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [X] | 9/12/2026 | ETU 2 |
| Liste et détail d'une commande avec le client et les lignes | [X] | 9/12/2026 | ETU 2 |
| Un utilisateur ne modifie que ses propres commandes | [X] | 9/12/2026 | ETU 2 |
| Annulation d'une commande par le gestionnaire | [X] | 9/12/2026 | ETU 2 |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**
Le serveur assure l'addition des unit_price des details de rendez vous avec la fonction dans RendezVousDetailsModel calculateTotalForAppointment
Le prix unitaire est copié depuis le service lors de la réservation aprés conservé sur la ligne comme ça si les prix des services changent à un moment, le total des anciens rendez vous ne change pas

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

si un utilisateur ouvre la reservation d'un autre, ça renvoye un erreur http forbidden 
un utilisateur ne peut voir et modifier uniquement ses réservations

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [X] | 09/12/2026 | ETU 1 |
| Recherche textuelle avec délai de déclenchement | [X] | 10/12/2026 | ETU 1 |
| Filtres (statut, date, catégorie) | [X] | 10/12/2026 | ETU 1 |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [X] | 10/12/2026 | ETU 1 |
| Message clair quand aucun résultat ne correspond | [X] | 10/12/2026 | ETU 1 |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

…

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** …

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [X] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [ ] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Incription | … | … |

---

## Étape 5 : Suppression logique et suppression définitive

- [X] Champ `deleted_at` présent sur les entités concernées (utilisateur, service)
- [X] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne (soft delete)
- [X] Les listes et les recherches ignorent les lignes supprimées (filtres ajoutés dans les modèles)
- [X] Suppression définitive réservée à l'administrateur (méthodes `hardDeleteClient`, `hardDelete` ajoutées)
- [X] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**
Blocage de la suppression (logique ou définitive) si des rendez-vous sont liés au client ou au service. Cela préserve l'intégrité référentielle et l'historique des rendez-vous. La suppression définitive (hard delete) reste possible pour l'admin seulement si aucune donnée liée n'existe.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [X] | 11/12/2026 | ETU 2 |
| Chiffre d'affaires | [X] | 11/12/2026 | ETU 2 |
| Commandes en attente | [X] | 11/12/2026 | ETU 2 |
| Choix de la période | [X] | 11/12/2026 | ETU 2 |
| Graphique d'évolution adapté à la donnée | [X] | 11/12/2026 | ETU 2 |
| Totaux identiques à ceux des listes | [X] | 11/12/2026 | ETU 2 |

**Type de graphique choisi et justification :**  graphique en barre est mieux qu'un camambert ou une courbe pour comparer les totaux par intervalle de temps

**Requête SQL principale du tableau de bord (à coller) :**

``` sql 
        SELECT strftime(:fmt, rv.date_heure) AS bucket,
       COUNT(rv.id) AS total_count,
       COALESCE(SUM(CASE WHEN s.libelle NOT IN ('Annulé', 'Absent') THEN 1 ELSE 0 END), 0) AS active_count,
       COALESCE(SUM(CASE WHEN s.libelle = 'Terminé' THEN appt_totals.total ELSE 0 END), 0) AS revenue_realized,
       COALESCE(SUM(CASE WHEN s.libelle IN ('Planifié', 'Confirmé') THEN appt_totals.total ELSE 0 END), 0) AS revenue_planned
FROM rendez_vous rv
LEFT JOIN rendez_vous_statut s ON s.id = rv.rendez_vous_statut_id
LEFT JOIN (
    SELECT rendez_vous_id, COALESCE(SUM(unit_price), 0) AS total
    FROM rendez_vous_details
    GROUP BY rendez_vous_id
) AS appt_totals ON appt_totals.rendez_vous_id = rv.id
WHERE date(rv.date_heure) BETWEEN :start AND :end
GROUP BY bucket
ORDER BY bucket ASC;
…
```

---

## Étape 7 : Profil et paramètres

- [X] Modification du nom et de l'e-mail
- [X] Changement de mot de passe avec saisie de l'ancien
- [X] Aucun champ « rôle » accepté dans une requête de profil
- [X] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** le test envoie `role=admin` avec une requête de profil d'un compte client. Le nom, le prénom et l'e-mail sont mis à jour, mais le rôle reste `client`.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [X] Fil d'Ariane sur les écrans de détail et de formulaire
- [X] Retour arrière et rafraîchissement sans perte de contexte
- [X] Message de succès et d'erreur après chaque action
- [X] Indicateur de chargement ou retour visuel après une action
- [X] État « liste vide » avec consigne
- [X] Aucune trace technique affichée à l'utilisateur
- [X] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** 
Services -> voir detail d'un service
Rendez-vous -> voir detail d'un rendez vous 
---

## Étape 9 : Design finalisé

- [X] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [X] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [ ] Contraste du texte vérifié avec un outil (valeur mesurée : …)
- [ ] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

…

---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Maquettes et charte ajoutées au dépôt
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [X] S'inscrire, puis se connecter
- [X] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [X] Créer une commande de deux lignes pour ce client
- [X] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [X] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [X] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [X] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [ ] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Double envoie de formulaire | Codex integré à VScode | Verification si les formulaires du projet sont protégé contre le double envoi de données | Test  | aucune |
| Dashboard  | Codex integré à VScode | generation de code php pour l'affiche de la page dashboard avec les données envoyé à la page depuis le controller, generation du js pour les graphe du dahsboard | vérification visuelle de la cohérence des données affichées sur le dahsboard avec ceux des listes faits précédemment | aucune |
| Explication de csrfToken | ChatGpt | explication de la différence entre HasValidToken et getCsrfToken | test en code | … |
| Étape 7 : profil et paramètres | Codex | Ajout de la page profil, modification des informations du compte et changement du mot de passe après vérification de l'ancien | 3 tests PHPUnit ciblés, dont une tentative de modification du rôle par requête | Le rôle est ignoré et reste inchangé |




**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**
lors de la génération du Trait csrfToken, l'ia a créer deux variable session ce qui a poser probleme parce que les controller possédaient séjà tous une variable session pour stocker les informations de l'utilisateur connecté, on aurait pu seulement changer le nom de la variable session dans la classe Csrf token
…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**
le token csrf c'est une forme de protection de l'application contre les actions sur un site web allant à l'insu de l'utilisateur, ça protege les formulaires contre les requetes externes, le serveur crée un token et demande au formulaire de le renvoyer lors de sa soumission 

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 8/12/2026 | estimation 5h | Service module | order, tri, verification formulaire, suppression logique ,dashboard, test | … |
| 9/12/2026 | estimation 5h | Rendez vous | tri, verification formulaire, suppression logique , dashboard, test | … |
| 10/12/2026 | estimation 6h | Tri, verification formulaire | suppression logique , dashboard, test| … |
| 11/12/2026 | 3h | suppression, dahsboard, test, design | profil | |



---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Module Services et catégories, Tri, recherche et filtre, Profil et paramètres |
| Membre 2 (ETU 2) | Module Rendez Vous, Dashboard, Suppression, Formulaire |

---

## Bilan du binôme

**Points réussis :**  SErvice Module, Rendez Vous Module, Tri, Recherche, Filtre, Suppression, Dashboard

**Difficultés principales du projet :** Résolution de conflits, 

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** CSRFToken

**Points à reprendre avec l'enseignant :** savoir bien concevoir la base de données pour un projet précis
