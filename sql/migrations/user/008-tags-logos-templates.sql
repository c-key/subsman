CREATE TABLE contract_tags (
 contract_id TEXT NOT NULL REFERENCES contracts(id) ON DELETE CASCADE,
 name TEXT NOT NULL, PRIMARY KEY (contract_id, name)
);
CREATE TABLE logos (name TEXT PRIMARY KEY, image TEXT NOT NULL);
CREATE TABLE templates (name TEXT PRIMARY KEY, fields TEXT NOT NULL);
