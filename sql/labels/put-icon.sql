INSERT INTO icons (kind, name, icon) VALUES (?, ?, ?) ON CONFLICT(kind, name) DO UPDATE SET icon=excluded.icon;
