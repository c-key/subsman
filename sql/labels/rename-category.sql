UPDATE contracts SET category=:to, revision=revision+1 WHERE category=:from;
