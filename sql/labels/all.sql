WITH uses AS (
 SELECT 'category' AS kind, category AS name, id FROM contracts
 UNION SELECT 'profile', profile, id FROM contracts
 UNION SELECT 'paymentMethod', payment_method, id FROM contracts
 UNION SELECT 'provider', provider, contract_id FROM terms
 UNION SELECT 'tag', name, contract_id FROM contract_tags
)
SELECT kind, name, COUNT(uses.id) AS contracts FROM labels LEFT JOIN uses USING (kind, name) GROUP BY kind, name ORDER BY kind, name;
