-- No foreign key, because the note has to outlive the admin's account. The name is the one the admin had back then.
ALTER TABLE accounts ADD COLUMN invited_by TEXT;
ALTER TABLE accounts ADD COLUMN invited_by_name TEXT;
ALTER TABLE accounts ADD COLUMN invited_at INTEGER;
