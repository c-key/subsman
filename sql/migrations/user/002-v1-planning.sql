ALTER TABLE contracts ADD COLUMN payment_count INTEGER;
ALTER TABLE contracts ADD COLUMN payment_unit TEXT;
ALTER TABLE contracts ADD COLUMN renewal_count INTEGER;
ALTER TABLE contracts ADD COLUMN renewal_unit TEXT;
ALTER TABLE contracts ADD COLUMN notice_count INTEGER;
ALTER TABLE contracts ADD COLUMN notice_unit TEXT;
ALTER TABLE contracts ADD COLUMN reminders INTEGER NOT NULL DEFAULT 1;
ALTER TABLE contracts ADD COLUMN tracking TEXT NOT NULL DEFAULT 'manual';
ALTER TABLE contracts ADD COLUMN tracked_from TEXT NOT NULL DEFAULT '1970-01-01';
ALTER TABLE contracts ADD COLUMN suspended_on TEXT;
ALTER TABLE terms ADD COLUMN provider TEXT NOT NULL DEFAULT '';
ALTER TABLE contracts ADD COLUMN category TEXT NOT NULL DEFAULT '';
ALTER TABLE contracts ADD COLUMN profile TEXT NOT NULL DEFAULT '';
ALTER TABLE contracts ADD COLUMN payment_method TEXT NOT NULL DEFAULT '';
ALTER TABLE contracts ADD COLUMN color TEXT NOT NULL DEFAULT '#445577';
ALTER TABLE contracts ADD COLUMN notes TEXT NOT NULL DEFAULT '';
ALTER TABLE contracts ADD COLUMN link TEXT NOT NULL DEFAULT '';
-- Existing contracts start tracking with the update, so no backlog of open payments appears.
UPDATE contracts SET tracked_from = date('now');
UPDATE contracts SET payment_count = payment_months, payment_unit = 'month' WHERE payment_months IS NOT NULL;
ALTER TABLE contracts DROP COLUMN payment_months;
ALTER TABLE terms ADD COLUMN billing_first TEXT;
ALTER TABLE terms ADD COLUMN billing_count INTEGER;
ALTER TABLE terms ADD COLUMN billing_unit TEXT;
CREATE TABLE payments (
 contract_id TEXT NOT NULL REFERENCES contracts(id) ON DELETE CASCADE,
 due TEXT NOT NULL, status TEXT NOT NULL, minor INTEGER NOT NULL, currency TEXT NOT NULL, tier TEXT NOT NULL,
 covered_until TEXT, paid_on TEXT, note TEXT NOT NULL, automatic INTEGER NOT NULL,
 PRIMARY KEY (contract_id, due)
);
