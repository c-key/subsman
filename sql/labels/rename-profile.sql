UPDATE contracts SET profile=:to, revision=revision+1 WHERE profile=:from;
