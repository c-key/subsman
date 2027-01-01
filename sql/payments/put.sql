INSERT OR REPLACE INTO payments (contract_id, due, status, minor, currency, tier, covered_until, paid_on, note, automatic)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?);
