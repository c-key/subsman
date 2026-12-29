SELECT id, hash, blocked FROM accounts WHERE email = ? OR username = ? COLLATE NOCASE;
