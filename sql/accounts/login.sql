SELECT id, hash FROM accounts WHERE email = ? OR username = ? COLLATE NOCASE;
