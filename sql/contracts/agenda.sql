SELECT c.*, t.starts, t.decision
FROM contracts c
LEFT JOIN terms t ON t.contract_id = c.id AND t.starts >= :today
WHERE c.ends IS NULL OR c.ends >= :today
ORDER BY c.id, t.starts;
