SELECT c.id, c.name, c.start, c.ends, c.cancel_by, c.renewal,
       t.minor, t.currency, t.tier
FROM contracts AS c
LEFT JOIN terms AS t
  ON t.contract_id = c.id
 AND t.starts = (
     SELECT MAX(previous.starts)
     FROM terms AS previous
     WHERE previous.contract_id = c.id AND previous.starts <= :today
 )
 AND (c.ends IS NULL OR c.ends >= :today)
ORDER BY c.name COLLATE NOCASE, c.id;
