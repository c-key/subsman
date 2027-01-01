INSERT INTO logos (name, image) VALUES (?, ?) ON CONFLICT(name) DO UPDATE SET image=excluded.image;
