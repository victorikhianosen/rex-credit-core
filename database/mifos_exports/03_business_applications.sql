-- ============================================================================
-- 03  Migrate Business Applications from CSV
-- Run only after 01 has finished: primary_account_no must already be a
-- migrated savings account.  The importer stamps savings.business_id with the
-- new business — when one account owns two businesses the LAST row wins, so
-- rows are ordered by Id; terminals pick their business explicitly via
-- business_code in 05, so that order does not decide terminal linkage.
--
-- business_type is mapped onto the importer's four values; Partnership and
-- Self proprietor -> 'business name' (decision 2026-10-01).
-- No next-of-kin columns: every next_of_kin_* field in ba_business is empty.
-- ============================================================================
SELECT
    TRIM(b.Primary_Account_No)                                                 AS primary_account_no,
    COALESCE(TRIM(b.Business_Name), '')                                        AS business_name,
    TRIM(b.Business_Code)                                                      AS business_code,
    CASE LOWER(TRIM(b.Business_Type))
        WHEN 'limited liability company'  THEN 'limited liability'
        WHEN 'business name registration' THEN 'business name'
        WHEN 'partnership'                THEN 'business name'
        WHEN 'self proprietor'            THEN 'business name'
        WHEN 'not registered'             THEN 'not registered'
        ELSE ''
    END                                                                        AS business_type,
    COALESCE(TRIM(b.Business_Sector), '')                                      AS business_sector,
    COALESCE(TRIM(b.Business_Address), '')                                     AS business_address,
    COALESCE(TRIM(b.State), '')                                                AS state,
    COALESCE(TRIM(b.LGA), '')                                                  AS lga,
    COALESCE(TRIM(b.Country), '')                                              AS country,
    COALESCE(TRIM(b.Business_Reg_No), '')                                      AS business_reg_no,
    COALESCE(TRIM(b.Business_Tax_Id), '')                                      AS business_tax_id,
    COALESCE(TRIM(b.Business_Email), '')                                       AS business_email,
    COALESCE(TRIM(b.Business_Mobile_No), '')                                   AS business_mobile_no,
    COALESCE(TRIM(b.Business_Website), '')                                     AS business_website
FROM ba_business b
JOIN ba_account a
  ON a.account_no = b.Primary_Account_No
 AND a.status = 'ACTIVE'
 AND TRIM(a.account_no) REGEXP '^[0-9]{10}$'
WHERE NULLIF(TRIM(b.Business_Code), '') IS NOT NULL
ORDER BY b.Id;

-- ---------------------------------------------------------------------------
-- Excluded rows (reconciliation — not uploaded)
-- ---------------------------------------------------------------------------
-- SELECT b.Id, b.Business_Code, b.Business_Name, b.Primary_Account_No,
--        CASE WHEN NULLIF(TRIM(b.Primary_Account_No), '') IS NULL THEN 'no primary account'
--             WHEN a.id IS NULL THEN 'primary account not in ba_account'
--             WHEN a.status <> 'ACTIVE' THEN 'primary account not ACTIVE'
--             WHEN TRIM(a.account_no) NOT REGEXP '^[0-9]{10}$' THEN 'primary account number invalid'
--             ELSE 'no business code' END AS reason
-- FROM ba_business b
-- LEFT JOIN ba_account a ON a.account_no = b.Primary_Account_No
-- WHERE a.id IS NULL OR a.status <> 'ACTIVE' OR TRIM(a.account_no) NOT REGEXP '^[0-9]{10}$'
--    OR NULLIF(TRIM(b.Business_Code), '') IS NULL
-- ORDER BY b.Id;
