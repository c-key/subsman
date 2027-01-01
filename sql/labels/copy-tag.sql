INSERT OR IGNORE INTO contract_tags (contract_id, name) SELECT contract_id, :to FROM contract_tags WHERE name=:from;
