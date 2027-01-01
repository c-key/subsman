INSERT INTO rates (day, rates) VALUES (:day, :rates) ON CONFLICT(day) DO UPDATE SET rates=excluded.rates;
