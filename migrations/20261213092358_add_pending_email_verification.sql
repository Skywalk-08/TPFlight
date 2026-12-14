-- Add columns for pending email change verification
-- The new email is stored in pending_email until verified

ALTER TABLE utilisateur ADD COLUMN pending_email VARCHAR(100) DEFAULT NULL;
ALTER TABLE utilisateur ADD COLUMN pending_email_verification_token_hash CHAR(64) DEFAULT NULL;
ALTER TABLE utilisateur ADD COLUMN pending_email_verification_expires_at DATETIME DEFAULT NULL;

-- Index for faster lookups by pending email token
CREATE INDEX idx_utilisateur_pending_email_token ON utilisateur(pending_email_verification_token_hash);