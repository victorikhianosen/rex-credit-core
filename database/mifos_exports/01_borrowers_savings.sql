-- ============================================================================
-- 01  Migrate Borrowers + Savings from CSV (Mifos)
--     also used, unchanged, as FILE A of 02 (KYC backfill)
-- Source: legacy rexbank DB (mifos_backup locally).  MySQL 5.7 compatible.  Run, export result to CSV
-- with a header row.  Never open the CSV in Excel — it strips leading zeros
-- from account numbers like 0000452920.
--
-- Every column is COALESCEd to '' so no client can write the literal text
-- "NULL" into the file (a "NULL" email would group unrelated people together).
--
-- Rows: ACTIVE accounts with a valid 10-digit account number, ordered by id.
-- savings_product names the product; customer_category is only the fallback.
-- account_owner_id / customer_id are ignored by 01 and read by 02.
-- ============================================================================
SELECT
    TRIM(a.account_no)                                                         AS account_no,
    COALESCE(TRIM(
        -- collapse tabs/newlines and runs of spaces (MySQL 5.7 has no regex replace)
        REPLACE(REPLACE(REPLACE(REPLACE(
            REPLACE(REPLACE(REPLACE(a.account_name, CHAR(9), ' '), CHAR(10), ' '), CHAR(13), ' '),
        '  ', ' '), '  ', ' '), '  ', ' '), '  ', ' ')
    ), '')                                                                     AS account_name,
    'ACTIVE'                                                                   AS status,
    COALESCE(TRIM(a.email), '')                                                AS email,
    COALESCE(TRIM(a.mobile_no), '')                                            AS mobile_no,
    IF(TRIM(a.bvn) REGEXP '^[0-9]{11}$', TRIM(a.bvn), '')                      AS bvn,
    IF(TRIM(a.national_id) REGEXP '^[0-9]{11}$', TRIM(a.national_id), '')      AS national_id,
    COALESCE(LOWER(TRIM(a.customer_category)), '')                             AS customer_category,
    COALESCE(TRIM(a.customer_tier), '')                                        AS customer_tier,
    CASE
        WHEN a.is_merchant = 1 OR LOWER(TRIM(a.customer_category)) = 'merchant' THEN 'Rex Merchants'
        WHEN LOWER(TRIM(a.customer_category)) = 'business'                     THEN 'RexBiz'
        ELSE 'Rex Channels'
    END                                                                        AS savings_product,
    COALESCE(TRIM(a.account_owner_id), '')                                     AS account_owner_id,
    COALESCE(TRIM(a.customer_id), '')                                          AS customer_id
FROM ba_account a
WHERE a.status = 'ACTIVE'
  AND TRIM(a.account_no) REGEXP '^[0-9]{10}$'
ORDER BY a.id;

-- ---------------------------------------------------------------------------
-- Excluded rows (for the reconciliation report — not uploaded)
-- ---------------------------------------------------------------------------
-- SELECT a.id, a.account_no, a.account_name, a.status, a.customer_category,
--        CASE WHEN a.status <> 'ACTIVE' THEN 'not ACTIVE'
--             ELSE 'account_no is not 10 digits' END AS reason
-- FROM ba_account a
-- WHERE a.status <> 'ACTIVE' OR a.account_no IS NULL OR TRIM(a.account_no) NOT REGEXP '^[0-9]{10}$'
-- ORDER BY a.id;
