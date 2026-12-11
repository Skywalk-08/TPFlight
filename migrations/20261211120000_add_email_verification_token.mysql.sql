-- Store only the hash of the one-time email verification token.
ALTER TABLE utilisateur ADD COLUMN email_verification_token_hash CHAR(64) DEFAULT NULL;
ALTER TABLE utilisateur ADD COLUMN email_verification_expires_at DATETIME DEFAULT NULL;
