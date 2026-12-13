UPDATE contracts SET name=?, start=?, payment=?, payment_months=?, renewal=?, cancel_by=?, ends=?, lead_days=?, revision=revision+1
WHERE id=? AND revision=?;
