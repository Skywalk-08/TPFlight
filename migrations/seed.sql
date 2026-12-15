-- Données de démonstration pour le cabinet dentaire (SQLite).
-- À exécuter après schema.sql sur une base vide.
PRAGMA foreign_keys = ON;

INSERT INTO role (id, libelle) VALUES
    ('admin', 'Administrateur'),
    ('praticien', 'Praticien'),
    ('secretaire', 'Secrétaire'),
    ('client', 'Client');

-- Comptes de démonstration. Les mots de passe sont préhachés en bcrypt
-- (ne pas réutiliser en production). Les emails sont déjà vérifiés.
INSERT INTO utilisateur (id, nom, prenom, email, mot_de_passe, role_id, email_verified_at) VALUES
    (1, 'Rakoto', 'Miora', 'admin@dentexemple.test', '$2y$10$rWCGPL3k8Vympg0ynmhU2OYzPXHPs6T7JBsdoYAlUa9mo1S9cswnO', 'admin', '2026-12-01 00:00:00'),
    (2, 'Andria', 'Hery', 'hery.andria@dentexemple.test', '$2y$10$ClcWa6.9kADgzBrTJabZVOm55BeGqkzCSRv7VuoP33T4QxwxPLOg6', 'praticien', '2026-12-01 00:00:00'),
    (3, 'Rasoanaivo', 'Lalao', 'lalao.rasoanaivo@dentexemple.test', '$2y$10$WFvh1URiEv/m8mVv8l/5SOkTRAVJKdHPi2Yw390SAtpsB6IvbeE5G', 'secretaire', '2026-12-01 00:00:00'),
    (4, 'Rakoto', 'Tiana', 'tiana.rakoto@exemple.test', '$2y$10$8bQ9zBzkzOGA/oJcY2csUuDz27dssyC9wLJVLjDB5PCKI1.5c1pIi', 'client', '2026-12-01 00:00:00'),
    (5, 'Rabe', 'Niry', 'niry.rabe@exemple.test', '$2y$10$qHc46hAekUAbleKu0XSs7.7Wso.c2kgCd5swInWLV47kCPncSve.y', 'client', '2026-12-01 00:00:00'),
    (6, 'Andrianina', 'Fara', 'fara.andrianina@exemple.test', '$2y$10$hX8Xo7IejQD/J8M.xITT9uNQAXBei0fiX3N0hZ43yK5oJ2HRzYlQG', 'client', '2026-12-01 00:00:00'),
    (7, 'Razafindrakoto', 'Mamy', 'mamy.razafindrakoto@exemple.test', '$2y$10$QvZC3GoAzS6Uh9EJxrzwj.KxK4gQ9P.56yGIPIgL8qjee1Qb8C6ge', 'client', '2026-12-01 00:00:00'),
    (8, 'Ranaivo', 'Soa', 'soa.ranaivo@exemple.test', '$2y$10$HPwPnoP3VuGPLqEYF5iBh.bZJxsAYmGCHmOMiy6bVeZ1l9YCOD9Zu', 'client', '2026-12-01 00:00:00'),
    (9, 'Rakotomalala', 'Haja', 'haja.rakotomalala@exemple.test', '$2y$10$O75qtiPupm44Yt65Bbgj8eII0NCuu11V1Y7bPJFFTnbwqYpuq.Oiy', 'client', '2026-12-01 00:00:00'),
    (10, 'Admin', 'Local', 'admin.local@dentexemple.test', '$2y$10$Dcfao8HI7f9Chq4VHLxSBuihW8qhaBo8pAAEYzAKuaDAomqs1HUTG', 'admin', '2026-12-01 00:00:00');

INSERT INTO fiche_client (id, genre, client_id, date_naissance, description) VALUES
    (1, 'Femme', 4, '1992-04-18', 'Patiente régulière, contrôle annuel.'),
    (2, 'Homme', 5, '1985-11-02', 'Sensibilité dentaire signalée sur les molaires.'),
    (3, 'Femme', 6, '2001-07-25', 'Première consultation au cabinet.'),
    (4, 'Homme', 7, '1978-01-09', 'Suivi parodontal.'),
    (5, 'Femme', 8, '2012-09-14', 'Patiente mineure, accompagnée de son parent.'),
    (6, 'Homme', 9, '1996-06-30', 'Détartrage effectué récemment.');

INSERT INTO categorie (id, libelle, description) VALUES
    (1, 'Consultation et diagnostic', 'Examen de la dentition et évaluation de l''état de santé bucco-dentaire.'),
    (2, 'Soins préventifs', 'Prévention des caries et des maladies des gencives.'),
    (3, 'Soins conservateurs', 'Traitement et réparation des dents endommagées.'),
    (4, 'Endodontie', 'Traitement de l''intérieur de la dent, notamment de la pulpe dentaire.'),
    (5, 'Chirurgie dentaire', 'Interventions chirurgicales sur les dents et les tissus environnants.'),
    (6, 'Soins parodontaux', 'Traitement des maladies des gencives et des tissus qui soutiennent les dents.'),
    (7, 'Orthodontie', 'Correction de l''alignement des dents et des mâchoires.'),
    (8, 'Prothèses dentaires', 'Remplacement ou restauration des dents absentes ou très endommagées.'),
    (9, 'Soins esthétiques', 'Amélioration de l''apparence du sourire et des dents.'),
    (10, 'Radiologie dentaire', 'Examens radiologiques permettant d''observer les dents et les structures osseuses.'),
    (11, 'Implantologie', 'Remplacement des dents manquantes par des implants.'),
    (12, 'Urgences dentaires', 'Prise en charge des problèmes dentaires nécessitant une intervention rapide.');

-- Tarifs indicatifs en ariary; à ajuster selon les tarifs du cabinet.
-- Les identifiants 1 à 6 restent associés aux rendez-vous de démonstration ci-dessous.
INSERT INTO service (id, libelle, prix, categorie_id) VALUES
    (1, 'Consultation initiale', 30000.00, 1),
    (2, 'Détartrage', 80000.00, 2),
    (3, 'Traitement des caries', 120000.00, 3),
    (4, 'Extraction simple', 150000.00, 5),
    (5, 'Dévitalisation', 250000.00, 4),
    (6, 'Suivi orthodontique', 50000.00, 7),
    (7, 'Bilan bucco-dentaire', 30000.00, 1),
    (8, 'Contrôle dentaire', 20000.00, 1),
    (9, 'Polissage dentaire', 25000.00, 2),
    (10, 'Application de fluor', 25000.00, 2),
    (11, 'Scellement des sillons', 40000.00, 2),
    (12, 'Obturation dentaire', 150000.00, 3),
    (13, 'Restauration dentaire', 180000.00, 3),
    (14, 'Traitement de canal', 180000.00, 4),
    (15, 'Retraitement endodontique', 250000.00, 4),
    (16, 'Extraction complexe', 200000.00, 5),
    (17, 'Extraction des dents de sagesse', 250000.00, 5),
    (18, 'Traitement de la gingivite', 60000.00, 6),
    (19, 'Surfaçage radiculaire', 100000.00, 6),
    (20, 'Traitement parodontal', 150000.00, 6),
    (21, 'Pose d''appareil dentaire', 800000.00, 7),
    (22, 'Ajustement d''appareil', 50000.00, 7),
    (23, 'Couronne dentaire', 600000.00, 8),
    (24, 'Bridge', 1200000.00, 8),
    (25, 'Prothèse amovible', 500000.00, 8),
    (26, 'Prothèse complète', 900000.00, 8),
    (27, 'Blanchiment dentaire', 300000.00, 9),
    (28, 'Facettes dentaires', 600000.00, 9),
    (29, 'Remodelage esthétique', 150000.00, 9),
    (30, 'Radiographie rétroalvéolaire', 40000.00, 10),
    (31, 'Radiographie panoramique', 100000.00, 10),
    (32, 'Pose d''implant dentaire', 2500000.00, 11),
    (33, 'Contrôle implantaire', 30000.00, 11),
    (34, 'Traitement d''une douleur aiguë', 50000.00, 12),
    (35, 'Prise en charge d''un abcès', 120000.00, 12),
    (36, 'Traumatisme dentaire', 150000.00, 12);

INSERT INTO rendez_vous_statut (id, libelle) VALUES
    (1, 'Planifié'),
    (2, 'Confirmé'),
    (3, 'Terminé'),
    (4, 'Annulé'),
    (5, 'Absent');

INSERT INTO rendez_vous (id, date_heure, client_id, rendez_vous_statut_id) VALUES
    (1, '2026-12-02 09:00:00', 4, 3),
    (2, '2026-12-03 10:30:00', 5, 3),
    (3, '2026-12-05 14:00:00', 6, 4),
    (4, '2026-12-07 08:30:00', 7, 5),
    (5, '2026-12-08 09:30:00', 5, 2),
    (6, '2026-12-08 11:00:00', 8, 2),
    (7, '2026-12-09 15:00:00', 9, 1),
    (8, '2026-12-11 10:00:00', 4, 1),
    (9, '2026-12-12 13:30:00', 6, 2),
    (10, '2026-12-15 08:30:00', 7, 1);

INSERT INTO rendez_vous_details (id, rendez_vous_id, service_id) VALUES
    (1, 1, 2),
    (2, 2, 1),
    (3, 3, 3),
    (4, 4, 1),
    (5, 5, 3),
    (6, 6, 6),
    (7, 7, 2),
    (8, 8, 1),
    (9, 9, 1),
    (10, 10, 2);

-- Historique chronologique des changements de statut.
INSERT INTO historique_rendez_vous (id, rendez_vous_id, date_heure, rendez_vous_statut_id) VALUES
    (1, 1, '2026-11-25 09:00:00', 1),
    (2, 1, '2026-11-29 16:15:00', 2),
    (3, 1, '2026-12-02 09:45:00', 3),
    (4, 2, '2026-11-28 10:00:00', 1),
    (5, 2, '2026-12-01 11:20:00', 2),
    (6, 2, '2026-12-03 11:15:00', 3),
    (7, 3, '2026-12-01 14:00:00', 1),
    (8, 3, '2026-12-04 17:10:00', 4),
    (9, 4, '2026-12-02 08:30:00', 1),
    (10, 4, '2026-12-06 12:00:00', 2),
    (11, 4, '2026-12-07 08:45:00', 5),
    (12, 5, '2026-12-04 09:30:00', 1),
    (13, 5, '2026-12-06 10:00:00', 2),
    (14, 6, '2026-12-04 11:00:00', 1),
    (15, 6, '2026-12-06 15:30:00', 2),
    (16, 7, '2026-12-07 10:00:00', 1),
    (17, 8, '2026-12-07 11:00:00', 1),
    (18, 9, '2026-12-05 13:30:00', 1),
    (19, 9, '2026-12-07 09:15:00', 2),
    (20, 10, '2026-12-07 14:00:00', 1);
