INSERT INTO profiles (name, color, image) VALUES (?, ?, ?) ON CONFLICT(name) DO UPDATE SET color=excluded.color, image=excluded.image;
