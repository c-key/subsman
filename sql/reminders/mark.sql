INSERT INTO deliveries (event_key, lead_days, sent_at) VALUES (?, ?, ?)
ON CONFLICT (event_key) DO UPDATE SET lead_days = excluded.lead_days, sent_at = excluded.sent_at;
