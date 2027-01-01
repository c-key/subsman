-- One statement, so two admins cannot demote each other at the same time and leave none.
UPDATE accounts SET role = :role, blocked = :blocked
WHERE id = :id AND (
    role <> 'admin' OR blocked = 1
    OR (:role = 'admin' AND CAST(:blocked AS INTEGER) = 0)
    OR EXISTS (SELECT 1 FROM accounts AS other WHERE other.role = 'admin' AND other.blocked = 0 AND other.id <> :id)
);
