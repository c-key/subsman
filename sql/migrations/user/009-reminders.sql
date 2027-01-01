-- The shortest lead time sent so far. Zero means that no further reminder follows.
ALTER TABLE deliveries ADD COLUMN lead_days INTEGER NOT NULL DEFAULT 0;
UPDATE deliveries SET lead_days = COALESCE((SELECT contracts.lead_days FROM contracts WHERE contracts.id = substr(deliveries.event_key, 1, 32)), 0);
-- Several lead times separated by commas, such as 30,7.
ALTER TABLE contracts ADD COLUMN remind_before TEXT NOT NULL DEFAULT '14';
UPDATE contracts SET remind_before = lead_days;
ALTER TABLE contracts DROP COLUMN lead_days;
UPDATE templates SET fields = json_set(fields, '$.leadDays', json_array(json_extract(fields, '$.leadDays')));
