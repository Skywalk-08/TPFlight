PRAGMA foreign_keys = ON;

CREATE TABLE role(
    id TEXT PRIMARY KEY,
    libelle VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE utilisateur(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom VARCHAR(50) NOT NULL,
    prenom VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    email_verified_at DATETIME DEFAULT NULL,
    email_verification_token_hash CHAR(64) DEFAULT NULL,
    email_verification_expires_at DATETIME DEFAULT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    role_id TEXT NOT NULL,
    deleted_at DATETIME DEFAULT NULL,
    FOREIGN KEY (role_id) REFERENCES role(id),
    UNIQUE (id, role_id)
);

CREATE TABLE fiche_client(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    genre VARCHAR(10) NOT NULL,
    client_id INT NOT NULL UNIQUE,
    role_id TEXT NOT NULL DEFAULT 'client' CHECK (role_id = 'client'),
    date_naissance DATE NOT NULL
        CHECK (date(date_naissance) IS NOT NULL),
    description TEXT,
    FOREIGN KEY (client_id, role_id) REFERENCES utilisateur(id, role_id)
);

CREATE TABLE categorie(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle VARCHAR(60) NOT NULL UNIQUE,
    description TEXT
);

CREATE TABLE service(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle VARCHAR(50) NOT NULL,
    prix DECIMAL(10, 2) NOT NULL,
    categorie_id INT NOT NULL,
    deleted_at DATETIME DEFAULT NULL,
    FOREIGN KEY (categorie_id) REFERENCES categorie(id)
);

CREATE TABLE rendez_vous_statut(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle VARCHAR(50) NOT NULL
);


CREATE TABLE rendez_vous(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    date_heure DATETIME NOT NULL,
    client_id INT NOT NULL,
    rendez_vous_statut_id INT,
    FOREIGN KEY (client_id) REFERENCES utilisateur(id),
    FOREIGN KEY (rendez_vous_statut_id) REFERENCES rendez_vous_statut(id)
);

CREATE TABLE rendez_vous_details(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    rendez_vous_id INT NOT NULL,
    service_id INT NOT NULL,
    FOREIGN KEY (rendez_vous_id) REFERENCES rendez_vous(id),
    FOREIGN KEY (service_id) REFERENCES service(id),
    UNIQUE (rendez_vous_id, service_id)
);

CREATE TABLE historique_rendez_vous(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    rendez_vous_id INT,
    date_heure DATETIME NOT NULL,
    rendez_vous_statut_id INT,
    FOREIGN KEY (rendez_vous_id) REFERENCES rendez_vous(id),
    FOREIGN KEY (rendez_vous_statut_id) REFERENCES rendez_vous_statut(id)
);

CREATE INDEX IF NOT EXISTS idx_utilisateur_deleted_at ON utilisateur(deleted_at);
CREATE INDEX IF NOT EXISTS idx_service_deleted_at ON service(deleted_at);
