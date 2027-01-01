-- One statement like set-access, so two admins cannot remove each other at the same time.
DELETE FROM accounts
WHERE id = :id AND (
    role <> 'admin' OR blocked = 1
    OR EXISTS (SELECT 1 FROM accounts AS other WHERE other.role = 'admin' AND other.blocked = 0 AND other.id <> :id)
);
