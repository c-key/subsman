CREATE TABLE budgets (category TEXT NOT NULL, currency TEXT NOT NULL, minor INTEGER NOT NULL CHECK (minor>0), PRIMARY KEY (category, currency));
