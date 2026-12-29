-- An invitation ends when its admin loses the role.
SELECT hash, purpose, name, role, share, account_id, created_by, expires FROM links
WHERE hash = ? AND expires > ?
  AND (created_by IS NULL OR created_by IN (SELECT id FROM accounts WHERE role = 'admin' AND blocked = 0))
  AND (account_id IS NULL OR account_id IN (SELECT id FROM accounts WHERE blocked = 0));
