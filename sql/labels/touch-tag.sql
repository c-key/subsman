UPDATE contracts SET revision=revision+1 WHERE id IN (SELECT contract_id FROM contract_tags WHERE name=?);
