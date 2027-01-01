UPDATE contracts SET payment_method=:to, revision=revision+1 WHERE payment_method=:from;
