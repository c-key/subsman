-- The current name of the admin, or the former one if the account no longer exists.
SELECT account.id, COALESCE(admin.username, admin.email, account.invited_by_name) AS name, account.invited_at
FROM accounts AS account LEFT JOIN accounts AS admin ON admin.id = account.invited_by
WHERE account.invited_by IS NOT NULL;
