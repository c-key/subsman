CREATE TABLE IF NOT EXISTS login_attempts (
    ip TEXT PRIMARY KEY,
    expires INTEGER NOT NULL,
    attempts INTEGER NOT NULL
);
CREATE INDEX IF NOT EXISTS login_attempts_expiry ON login_attempts(expires);
