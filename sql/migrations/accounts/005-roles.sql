ALTER TABLE accounts ADD COLUMN role TEXT NOT NULL DEFAULT 'editor' CHECK (role IN ('viewer', 'editor', 'admin'));
ALTER TABLE accounts ADD COLUMN blocked INTEGER NOT NULL DEFAULT 0 CHECK (blocked IN (0, 1));
-- With several accounts the operator decides with the command set-role.
UPDATE accounts SET role = 'admin' WHERE (SELECT COUNT(*) FROM accounts) = 1;
CREATE TABLE shares (
    owner_id TEXT NOT NULL REFERENCES accounts(id) ON DELETE CASCADE,
    viewer_id TEXT NOT NULL REFERENCES accounts(id) ON DELETE CASCADE,
    PRIMARY KEY (owner_id, viewer_id),
    CHECK (owner_id <> viewer_id)
) WITHOUT ROWID;
CREATE INDEX shares_viewer ON shares(viewer_id);
CREATE TABLE links (
    hash TEXT PRIMARY KEY,
    purpose TEXT NOT NULL CHECK (purpose IN ('invite', 'reset')),
    name TEXT NOT NULL,
    role TEXT NOT NULL CHECK (role IN ('viewer', 'editor', 'admin')),
    share INTEGER NOT NULL CHECK (share IN (0, 1)),
    account_id TEXT REFERENCES accounts(id) ON DELETE CASCADE,
    created_by TEXT REFERENCES accounts(id) ON DELETE CASCADE,
    expires INTEGER NOT NULL,
    CHECK ((purpose = 'reset') = (account_id IS NOT NULL))
) WITHOUT ROWID;
