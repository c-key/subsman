SELECT *, (SELECT group_concat(name, char(10)) FROM (SELECT name FROM contract_tags WHERE contract_id=contracts.id ORDER BY name COLLATE NOCASE, name)) AS tags FROM contracts WHERE id = ?;
