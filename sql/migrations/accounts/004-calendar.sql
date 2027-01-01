ALTER TABLE accounts ADD COLUMN calendar_hash TEXT;
CREATE UNIQUE INDEX accounts_calendar ON accounts(calendar_hash);
