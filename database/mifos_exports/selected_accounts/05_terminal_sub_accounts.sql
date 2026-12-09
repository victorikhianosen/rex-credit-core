-- 05_terminal_sub_accounts — selected accounts only. Same columns/rules as ../05_terminal_sub_accounts.sql.
-- MySQL 5.7 compatible (no CTEs).  Edit the account list inside the `pk`
-- subquery — it appears once; keep the numbers quoted (account_no is text).
-- Virtual terminals keep their legacy 9973 number; physical terminals export
-- a blank terminal_virtual_account_no and get a newly issued one on import.
SELECT
    parent.account_no                                                          AS account_no,
    TRIM(t.serial_no)                                                          AS serial_no,
    COALESCE(v.account_no, '')                                                 AS terminal_virtual_account_no,
    IF(bp.id IS NOT NULL, COALESCE(TRIM(b.Business_Code), ''), '')             AS business_code,
    COALESCE(TRIM(t.merchant_id), '')                                          AS merchant_id,
    COALESCE(TRIM(t.terminal_id), '')                                          AS terminal_id,
    COALESCE(LOWER(TRIM(t.status)), 'active')                                  AS terminal_status,
    COALESCE(TRIM(t.merchant_name), '')                                        AS merchant_name
FROM ba_terminals t
LEFT JOIN baas_virtual_accounts v
  ON v.account_no = t.merchant_account_number
 AND t.is_virtual = 1
LEFT JOIN baas_accounts pa
  ON pa.partner_id = v.partner_id
LEFT JOIN ba_business b
  ON b.Merchant_Id = t.merchant_id
 AND NULLIF(TRIM(t.merchant_id), '') IS NOT NULL
-- the business is only usable if 03 migrated it (its primary account was migrated)
LEFT JOIN ba_account bp
  ON bp.account_no = b.Primary_Account_No
 AND bp.status = 'ACTIVE'
 AND TRIM(bp.account_no) REGEXP '^[0-9]{10}$'
 AND NULLIF(TRIM(b.Business_Code), '') IS NOT NULL
-- the parent must be a migrated savings account
JOIN ba_account parent
  ON parent.account_no = CASE
         WHEN t.is_virtual = 1 THEN COALESCE(pa.account_number, b.Primary_Account_No)
         ELSE t.merchant_account_number
     END
 AND parent.status = 'ACTIVE'
 AND TRIM(parent.account_no) REGEXP '^[0-9]{10}$'
JOIN (
    -- the listed accounts, plus the same customer's other accounts (same BVN)
    SELECT DISTINCT a2.account_no
    FROM ba_account l
    JOIN ba_account a2
      ON a2.account_no = l.account_no
         -- delete the next line to take ONLY the listed accounts
         OR (TRIM(l.bvn) REGEXP '^[0-9]{11}$' AND TRIM(a2.bvn) = TRIM(l.bvn))
    WHERE l.account_no IN ('1100191116', '1100185179')
      AND a2.status = 'ACTIVE'
      AND TRIM(a2.account_no) REGEXP '^[0-9]{10}$'
) pk ON pk.account_no = parent.account_no
WHERE NULLIF(TRIM(t.serial_no), '') IS NOT NULL
  AND (t.is_virtual = 0 OR v.id IS NOT NULL)
ORDER BY t.is_virtual DESC, t.id;
