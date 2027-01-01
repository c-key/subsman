INSERT INTO budgets (category, currency, minor)
SELECT :category, :currency, :minor WHERE :category='' OR EXISTS (SELECT 1 FROM labels WHERE kind='category' AND name=:category)
ON CONFLICT(category, currency) DO UPDATE SET minor=excluded.minor;
