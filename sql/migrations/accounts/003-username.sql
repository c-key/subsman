ALTER TABLE accounts ADD COLUMN username TEXT;
CREATE UNIQUE INDEX accounts_username ON accounts(username COLLATE NOCASE);
