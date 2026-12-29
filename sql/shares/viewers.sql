SELECT id, email, username, role, blocked FROM accounts JOIN shares ON viewer_id = id
WHERE owner_id = ? ORDER BY COALESCE(username, email) COLLATE NOCASE;
