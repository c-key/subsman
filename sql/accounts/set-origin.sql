UPDATE accounts SET invited_by = admin.id, invited_by_name = COALESCE(admin.username, admin.email), invited_at = :now
FROM accounts AS admin WHERE admin.id = :admin AND accounts.id = :id;
