-- ============================================================================
-- 08  Migrate Transactions from CSV (Mifos)
-- Run only after 01 (and last).  MySQL 5.7 compatible.  Audit/history backfill only — balances are
-- never touched.
--
-- The upload accepts at most 50,000 rows / 20 MB per file, so export in ID
-- ranges.  Step 1 prints the ranges; run step 2 once per range, putting
-- that range's from_id / to_id into the BETWEEN line, and upload in order.
--
-- Source traps handled here:
--   * CrDr is NULL in every row — direction is in the lowercase cr_dr column.
--   * POS card purchases succeed with Payment_Rsp_Code '00', not '000'; both
--     count as success (with a success status) and are written as '000',
--     the only code the importer accepts.
--   * Tran_Date is NULL on ~81k successful rows — falls back to Created_Date.
--     The time always comes from Created_Date (the importer otherwise uses
--     the time of the upload for a date-only value).
--   * Transactions on accounts that are not migrated (996… core-banking
--     accounts, 9973… virtual accounts, deactivated accounts) are dropped
--     (decision 2026-10-01).
-- ============================================================================

-- Step 1: ID ranges.  Each range spans 45,000 IDs, so it can never hold more
-- than 45,000 rows (IDs are unique) — no window functions needed on MySQL 5.7.
-- Skip any bucket whose row_count is 0.
SELECT FLOOR((t.ID - 1) / 45000) + 1 AS bucket,
       MIN(t.ID)                     AS from_id,
       MAX(t.ID)                     AS to_id,
       COUNT(*)                      AS row_count
FROM ba_account_trans t
JOIN ba_account a
  ON a.account_no = t.Account_No
 AND a.status = 'ACTIVE'
 AND TRIM(a.account_no) REGEXP '^[0-9]{10}$'
WHERE t.Payment_Rsp_Code IN ('000', '00')
  AND LOWER(TRIM(t.status)) IN ('success', 'successful')
  AND UPPER(TRIM(t.cr_dr)) IN ('C', 'D')
GROUP BY FLOOR((t.ID - 1) / 45000) + 1
ORDER BY bucket;

-- Step 2: one file per range
SELECT
    TRIM(t.Tran_Ref_No)                                                        AS tran_ref_no,
    TRIM(t.Account_No)                                                         AS account_no,
    '000'                                                                      AS payment_rsp_code,
    UPPER(TRIM(t.cr_dr))                                                       AS cr_dr,
    t.Amount                                                                   AS amount,
    CASE
        WHEN t.Tran_Date IS NULL THEN DATE_FORMAT(t.Created_Date, '%Y-%m-%d %H:%i:%s')
        ELSE CONCAT(DATE_FORMAT(t.Tran_Date, '%Y-%m-%d'), ' ',
                    COALESCE(DATE_FORMAT(t.Created_Date, '%H:%i:%s'), '00:00:00'))
    END                                                                        AS tran_date,
    COALESCE(NULLIF(TRIM(t.Tran_Desc), ''), NULLIF(TRIM(t.narration), ''), '') AS tran_desc,
    'success'                                                                  AS status,
    COALESCE(TRIM(t.card_no), '')                                              AS card_no,
    COALESCE(DATE_FORMAT(t.Value_Date, '%Y-%m-%d'), '')                        AS value_date,
    COALESCE(TRIM(t.Notes), '')                                                AS notes,
    COALESCE(DATE_FORMAT(t.Created_Date, '%Y-%m-%d %H:%i:%s'), '')             AS created_date,
    COALESCE(NULLIF(TRIM(t.geo_location), ''), NULLIF(TRIM(t.GeoLocation), ''), '') AS geo_location,
    COALESCE(TRIM(t.beneficiary_account), '')                                  AS beneficiary_account,
    COALESCE(TRIM(t.beneficiary_name), '')                                     AS beneficiary_name,
    COALESCE(TRIM(t.sender_name), '')                                          AS sender_name,
    COALESCE(TRIM(t.Debit_Account), '')                                        AS sender_account,
    COALESCE(TRIM(t.Channel_Type), '')                                         AS channel_type
FROM ba_account_trans t
JOIN ba_account a
  ON a.account_no = t.Account_No
 AND a.status = 'ACTIVE'
 AND TRIM(a.account_no) REGEXP '^[0-9]{10}$'
WHERE t.Payment_Rsp_Code IN ('000', '00')
  AND LOWER(TRIM(t.status)) IN ('success', 'successful')
  AND UPPER(TRIM(t.cr_dr)) IN ('C', 'D')
  AND t.ID BETWEEN 1 AND 45000          -- <- this range's from_id / to_id (step 1)
ORDER BY t.ID;
