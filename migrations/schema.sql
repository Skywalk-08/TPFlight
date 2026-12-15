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
    mot_de_passe VARCHAR(255) NOT NULL,
    role_id TEXT NOT NULL,
    deleted_at DATETIME DEFAULT NULL,
    email_verified_at DATETIME DEFAULT NULL,
    email_verification_token_hash CHAR(64) DEFAULT NULL,
    email_verification_expires_at DATETIME DEFAULT NULL,
    pending_email VARCHAR(100) DEFAULT NULL,
    pending_email_verification_token_hash CHAR(64) DEFAULT NULL,
    pending_email_verification_expires_at DATETIME DEFAULT NULL,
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
    description TEXT,
    categorie_id INT NOT NULL DEFAULT 1 REFERENCES categorie(id),
    deleted_at DATETIME DEFAULT NULL
);

CREATE TABLE rendez_vous_statut(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle VARCHAR(50) NOT NULL
);

CREATE TABLE rendez_vous(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    date_heure DATETIME NOT NULL,
    client_id INT NOT NULL,
    service_id INT,
    rendez_vous_statut_id INT,
    FOREIGN KEY (client_id) REFERENCES utilisateur(id),
    FOREIGN KEY (service_id) REFERENCES service(id),
    FOREIGN KEY (rendez_vous_statut_id) REFERENCES rendez_vous_statut(id)
);

CREATE TABLE historique_rendez_vous(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    rendez_vous_id INT,
    date_heure DATETIME NOT NULL,
    rendez_vous_statut_id INT,
    utilisateur_id INT,
    ancien_rendez_vous_statut_id INT,
    FOREIGN KEY (rendez_vous_id) REFERENCES rendez_vous(id),
    FOREIGN KEY (rendez_vous_statut_id) REFERENCES rendez_vous_statut(id)
);

CREATE TABLE rendez_vous_details(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    rendez_vous_id INT NOT NULL,
    service_id INT NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL DEFAULT 0,
    FOREIGN KEY (rendez_vous_id) REFERENCES rendez_vous(id),
    FOREIGN KEY (service_id) REFERENCES service(id),
    UNIQUE (rendez_vous_id, service_id)
);

CREATE TABLE audit_logs(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NULL,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(100) NULL,
    entity_id INTEGER NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES utilisateur(id) ON DELETE SET NULL
);

CREATE TABLE password_reset_tokens(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    token_hash VARCHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES utilisateur(id) ON DELETE CASCADE
);

CREATE TABLE password_reset_requests(
    email_hash VARCHAR(64) PRIMARY KEY,
    requested_at DATETIME NOT NULL
);

CREATE TABLE IF NOT EXISTS user_preferences (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    preference_key VARCHAR(100) NOT NULL,
    preference_value TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES utilisateur(id) ON DELETE CASCADE,
    UNIQUE (user_id, preference_key)
);

CREATE INDEX IF NOT EXISTS idx_utilisateur_deleted_at ON utilisateur(deleted_at);
CREATE INDEX IF NOT EXISTS idx_service_deleted_at ON service(deleted_at);
CREATE INDEX IF NOT EXISTS idx_utilisateur_pending_email_token ON utilisateur(pending_email_verification_token_hash);
CREATE INDEX IF NOT EXISTS idx_historique_rendez_vous_utilisateur ON historique_rendez_vous(utilisateur_id);
CREATE INDEX IF NOT EXISTS idx_historique_rendez_vous_ancien_statut ON historique_rendez_vous(ancien_rendez_vous_statut_id);
CREATE INDEX IF NOT EXISTS idx_audit_logs_created_at ON audit_logs(created_at);
CREATE INDEX IF NOT EXISTS idx_audit_logs_user_id ON audit_logs(user_id);
CREATE INDEX IF NOT EXISTS idx_user_preferences_user ON user_preferences(user_id);
