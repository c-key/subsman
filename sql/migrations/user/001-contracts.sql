CREATE TABLE IF NOT EXISTS contracts (
 id TEXT PRIMARY KEY, name TEXT NOT NULL, start TEXT NOT NULL, payment TEXT, payment_months INTEGER,
 renewal TEXT, cancel_by TEXT, ends TEXT, lead_days INTEGER NOT NULL, revision INTEGER NOT NULL
);
CREATE TABLE IF NOT EXISTS terms (
 contract_id TEXT NOT NULL REFERENCES contracts(id) ON DELETE CASCADE,
 starts TEXT NOT NULL, minor INTEGER NOT NULL, currency TEXT NOT NULL, tier TEXT NOT NULL,
 description TEXT NOT NULL, decision TEXT, PRIMARY KEY (contract_id, starts)
);
CREATE TABLE IF NOT EXISTS deliveries (event_key TEXT PRIMARY KEY, sent_at TEXT NOT NULL);
