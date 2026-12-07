-- Données de démonstration pour le cabinet dentaire (SQLite).
-- À exécuter après schema.sql sur une base vide.
PRAGMA foreign_keys = ON;

INSERT INTO role (id, libelle) VALUES
    ('admin', 'Administrateur'),
    ('praticien', 'Praticien'),
    ('secretaire', 'Secrétaire'),
    ('client', 'Client');

-- Comptes de démonstration. Les mots de passe sont des valeurs factices
-- préhachées en bcrypt (ne pas réutiliser en production).
INSERT INTO utilisateur (id, nom, prenom, email, mot_de_passe, role_id) VALUES
    (1, 'Rakoto', 'Miora', 'admin@dentexemple.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'admin'),
    (2, 'Andria', 'Hery', 'hery.andria@dentexemple.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'praticien'),
    (3, 'Rasoanaivo', 'Lalao', 'lalao.rasoanaivo@dentexemple.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'secretaire'),
    (4, 'Rakoto', 'Tiana', 'tiana.rakoto@exemple.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'client'),
    (5, 'Rabe', 'Niry', 'niry.rabe@exemple.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'client'),
    (6, 'Andrianina', 'Fara', 'fara.andrianina@exemple.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'client'),
    (7, 'Razafindrakoto', 'Mamy', 'mamy.razafindrakoto@exemple.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'client'),
    (8, 'Ranaivo', 'Soa', 'soa.ranaivo@exemple.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'client'),
    (9, 'Rakotomalala', 'Haja', 'haja.rakotomalala@exemple.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'client');

INSERT INTO fiche_client (id, genre, client_id, date_naissance, description) VALUES
    (1, 'Femme', 4, '1992-04-18', 'Patiente régulière, contrôle annuel.'),
    (2, 'Homme', 5, '1985-11-02', 'Sensibilité dentaire signalée sur les molaires.'),
    (3, 'Femme', 6, '2001-07-25', 'Première consultation au cabinet.'),
    (4, 'Homme', 7, '1978-01-09', 'Suivi parodontal.'),
    (5, 'Femme', 8, '2012-09-14', 'Patiente mineure, accompagnée de son parent.'),
    (6, 'Homme', 9, '1996-06-30', 'Détartrage effectué récemment.');

INSERT INTO service (id, libelle, description, prix) VALUES
    (1, 'Consultation', 'Examen bucco-dentaire et plan de soins.', 30000.00),
    (2, 'Détartrage', 'Détartrage et polissage.', 80000.00),
    (3, 'Soin de carie', 'Traitement d’une carie et restauration simple.', 120000.00),
    (4, 'Extraction', 'Extraction dentaire simple après examen.', 150000.00),
    (5, 'Dévitalisation', 'Traitement endodontique.', 250000.00),
    (6, 'Contrôle orthodontique', 'Visite de suivi orthodontique.', 50000.00);

INSERT INTO rendez_vous_statut (id, libelle) VALUES
    (1, 'Planifié'),
    (2, 'Confirmé'),
    (3, 'Terminé'),
    (4, 'Annulé'),
    (5, 'Absent');

INSERT INTO rendez_vous (id, date_heure, client_id, service_id, rendez_vous_statut_id) VALUES
    (1, '2026-12-02 09:00:00', 4, 2, 3),
    (2, '2026-12-03 10:30:00', 5, 1, 3),
    (3, '2026-12-05 14:00:00', 6, 3, 4),
    (4, '2026-12-07 08:30:00', 7, 1, 5),
    (5, '2026-12-08 09:30:00', 5, 3, 2),
    (6, '2026-12-08 11:00:00', 8, 6, 2),
    (7, '2026-12-09 15:00:00', 9, 2, 1),
    (8, '2026-12-11 10:00:00', 4, 1, 1),
    (9, '2026-12-12 13:30:00', 6, 1, 2),
    (10, '2026-12-15 08:30:00', 7, 2, 1);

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
