-- Add nullable verification timestamp to existing MySQL user accounts.
ALTER TABLE utilisateur ADD COLUMN email_verified_at DATETIME DEFAULT NULL;
