-- 01_borrowers_savings — selected accounts only. Same columns/rules as ../01_borrowers_savings.sql.
-- MySQL 5.7 compatible (no CTEs).  Edit the account list inside the `pk`
-- subquery — it appears once; keep the numbers quoted (account_no is text).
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
JOIN (
    -- the listed accounts, plus the same customer's other accounts (same BVN)
    SELECT DISTINCT a2.account_no
    FROM ba_account l
    JOIN ba_account a2
      ON a2.account_no = l.account_no
         -- delete the next line to take ONLY the listed accounts
         OR (TRIM(l.bvn) REGEXP '^[0-9]{11}$' AND TRIM(a2.bvn) = TRIM(l.bvn))
    WHERE l.account_no IN (
        '1200029704', '1200029766', '1200029711', '1200029797', '1200029742', '1200029780',
        '1200031891', '1200033455', '1100051218', '1200052878', '1200035112', '1200065704',
        '1200066275', '1200066282', '1200074649', '1200081700', '1200086073', '1200098146',
        '1200098201', '1200100645', '1200100652', '1200103873', '1200105042', '1200107974',
        '1200107383', '1200121701'
    )
      AND a2.status = 'ACTIVE'
      AND TRIM(a2.account_no) REGEXP '^[0-9]{10}$'
) pk ON pk.account_no = a.account_no
WHERE a.status = 'ACTIVE'
  AND TRIM(a.account_no) REGEXP '^[0-9]{10}$'
ORDER BY a.id;
