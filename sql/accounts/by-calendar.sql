SELECT id FROM accounts WHERE calendar_hash=? AND blocked=0 AND role<>'viewer';
