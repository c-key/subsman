CREATE TABLE labels (kind TEXT NOT NULL, name TEXT NOT NULL, PRIMARY KEY (kind, name));
INSERT INTO labels (kind, name)
SELECT 'category', category FROM contracts WHERE category<>''
UNION SELECT 'profile', profile FROM contracts WHERE profile<>''
UNION SELECT 'paymentMethod', payment_method FROM contracts WHERE payment_method<>''
UNION SELECT 'provider', provider FROM terms WHERE provider<>'';
CREATE TABLE preferences (name TEXT PRIMARY KEY, value TEXT NOT NULL);
