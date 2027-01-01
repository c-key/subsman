INSERT OR IGNORE INTO labels (kind, name)
SELECT 'category', category FROM contracts WHERE id=:id AND category<>''
UNION SELECT 'profile', profile FROM contracts WHERE id=:id AND profile<>''
UNION SELECT 'paymentMethod', payment_method FROM contracts WHERE id=:id AND payment_method<>''
UNION SELECT 'provider', provider FROM terms WHERE contract_id=:id AND provider<>''
UNION SELECT 'tag', name FROM contract_tags WHERE contract_id=:id;
