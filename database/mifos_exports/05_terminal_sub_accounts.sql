-- ============================================================================
-- 05  Migrate Terminal Savings Sub-Accounts from CSV          (MySQL 5.7 compatible)
-- Run only after 01 and 03.  EVERY terminal gets its own sub-account:
--
--   * virtual terminal (is_virtual = 1): keeps its legacy number
--       t.merchant_account_number = baas_virtual_accounts.account_no
--         -> terminal_virtual_account_no (9973…, reused verbatim)
--       parent savings = baas_accounts.account_number of the VA's partner
--         (falls back to the business's Primary_Account_No)
--   * physical terminal (is_virtual = 0): settled straight into the merchant's
--     own account in the old system, so it has no number of its own
--         -> terminal_virtual_account_no = ''  -> rexcore mints a new 9973 number
--       parent savings = t.merchant_account_number
--
--   business_code: ba_business via Merchant_Id (only when 03 migrated it).
--   Rows with a legacy number sort first; the importer also runs them first,
--   so a new number can never take a legacy number still waiting to import.
--   Left out: terminals with no serial number, virtual terminals whose
--   virtual account is missing, and terminals whose parent was not migrated.
-- ============================================================================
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
WHERE NULLIF(TRIM(t.serial_no), '') IS NOT NULL
  AND (t.is_virtual = 0 OR v.id IS NOT NULL)
ORDER BY t.is_virtual DESC, t.id;

-- ---------------------------------------------------------------------------
-- Excluded terminals (reconciliation — not uploaded)
-- ---------------------------------------------------------------------------
-- SELECT t.id, t.serial_no, t.is_virtual, t.status, t.merchant_id, t.merchant_account_number,
--        CASE WHEN NULLIF(TRIM(t.serial_no), '') IS NULL THEN 'no serial number'
--             WHEN t.is_virtual = 1 AND v.id IS NULL THEN 'virtual account missing'
--             ELSE 'parent account not migrated' END AS reason
-- FROM ba_terminals t
-- LEFT JOIN baas_virtual_accounts v ON v.account_no = t.merchant_account_number AND t.is_virtual = 1
-- LEFT JOIN baas_accounts pa ON pa.partner_id = v.partner_id
-- LEFT JOIN ba_business b ON b.Merchant_Id = t.merchant_id AND NULLIF(TRIM(t.merchant_id), '') IS NOT NULL
-- LEFT JOIN ba_account parent
--        ON parent.account_no = CASE WHEN t.is_virtual = 1 THEN COALESCE(pa.account_number, b.Primary_Account_No)
--                                    ELSE t.merchant_account_number END
--       AND parent.status = 'ACTIVE' AND TRIM(parent.account_no) REGEXP '^[0-9]{10}$'
-- WHERE NULLIF(TRIM(t.serial_no), '') IS NULL OR (t.is_virtual = 1 AND v.id IS NULL) OR parent.id IS NULL
-- ORDER BY t.id;
--
-- Virtual accounts with no terminal (cannot be imported — the importer needs a serial):
-- SELECT v.account_no, v.partner_id, p.business_name, p.baas_environment
-- FROM baas_virtual_accounts v
-- LEFT JOIN baas_partners p ON p.id = v.partner_id
-- WHERE NOT EXISTS (SELECT 1 FROM ba_terminals t WHERE t.merchant_account_number = v.account_no)
-- ORDER BY v.partner_id, v.account_no;
