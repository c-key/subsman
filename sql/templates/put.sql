INSERT INTO templates (name, fields) VALUES (?, ?) ON CONFLICT(name) DO UPDATE SET fields=excluded.fields;
