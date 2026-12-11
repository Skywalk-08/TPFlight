CREATE TABLE IF NOT EXISTS password_reset_requests (
    email_hash VARCHAR(64) PRIMARY KEY,
    requested_at DATETIME NOT NULL
);
