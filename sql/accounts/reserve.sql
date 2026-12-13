INSERT INTO login_attempts (ip, expires, attempts) VALUES (?, ?, 1)
ON CONFLICT(ip) DO UPDATE SET attempts = attempts + 1 WHERE attempts < 12
RETURNING attempts;
