-- Add soft delete columns to utilisateur and service tables
-- SQLite version

-- Add deleted_at to utilisateur (for client soft delete)
ALTER TABLE utilisateur ADD COLUMN deleted_at DATETIME DEFAULT NULL;

-- Add deleted_at to service (for service soft delete)
ALTER TABLE service ADD COLUMN deleted_at DATETIME DEFAULT NULL;

-- Create indexes for performance on soft delete queries
CREATE INDEX IF NOT EXISTS idx_utilisateur_deleted_at ON utilisateur(deleted_at);
CREATE INDEX IF NOT EXISTS idx_service_deleted_at ON service(deleted_at);