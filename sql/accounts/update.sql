UPDATE accounts SET email = ?, username = ?, hash = COALESCE(?, hash) WHERE id = ?;
