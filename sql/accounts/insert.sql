-- The first account administers the installation.
INSERT INTO accounts (id, email, hash, username, role)
SELECT ?, ?, ?, ?, CASE WHEN EXISTS (SELECT 1 FROM accounts) THEN ? ELSE 'admin' END;
