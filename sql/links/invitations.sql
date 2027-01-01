SELECT hash, purpose, name, role, share, account_id, created_by, expires FROM links
WHERE purpose = 'invite' AND expires > ? AND created_by IN (SELECT id FROM accounts WHERE role = 'admin' AND blocked = 0)
ORDER BY expires, name COLLATE NOCASE;
