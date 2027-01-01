SELECT id, email, username, role, blocked FROM accounts JOIN shares ON owner_id = id
WHERE viewer_id = ? AND reminders = 1 AND blocked = 0 AND role <> 'viewer' ORDER BY COALESCE(username, email) COLLATE NOCASE;
