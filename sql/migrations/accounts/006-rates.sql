-- One euro costs these amounts on this day, as JSON such as {"USD":"1.0610"}. Text keeps every decimal place.
CREATE TABLE rates (
    day TEXT PRIMARY KEY,
    rates TEXT NOT NULL
) WITHOUT ROWID;
