-- Whether the viewer wants reminders for the contracts of the owner.
ALTER TABLE shares ADD COLUMN reminders INTEGER NOT NULL DEFAULT 0 CHECK (reminders IN (0, 1));
-- Holds only the latest run.
CREATE TABLE reminder_run (
    id INTEGER PRIMARY KEY CHECK (id = 1),
    finished INTEGER NOT NULL,
    sent INTEGER NOT NULL,
    failed INTEGER NOT NULL
);
