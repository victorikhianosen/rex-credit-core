-- 03_business_applications — selected accounts only. Same columns/rules as ../03_business_applications.sql.
-- MySQL 5.7 compatible (no CTEs).  Edit the account list inside the `pk`
-- subquery — it appears once; keep the numbers quoted (account_no is text).
SELECT
    TRIM(b.Primary_Account_No) AS primary_account_no,
    COALESCE(TRIM(b.Business_Name), '') AS business_name,
    TRIM(b.Business_Code) AS business_code,
    CASE LOWER(TRIM(b.Business_Type))
        WHEN 'limited liability company' THEN 'limited liability'
        WHEN 'business name registration' THEN 'business name'
        WHEN 'partnership' THEN 'business name'
        WHEN 'self proprietor' THEN 'business name'
        WHEN 'not registered' THEN 'not registered'
        ELSE ''
    END AS business_type,
    COALESCE(TRIM(b.Business_Sector), '') AS business_sector,
    COALESCE(TRIM(b.Business_Address), '') AS business_address,
    COALESCE(TRIM(b.State), '') AS state,
    COALESCE(TRIM(b.LGA), '') AS lga,
    COALESCE(TRIM(b.Country), '') AS country,
    COALESCE(TRIM(b.Business_Reg_No), '') AS business_reg_no,
    COALESCE(TRIM(b.Business_Tax_Id), '') AS business_tax_id,
    COALESCE(TRIM(b.Business_Email), '') AS business_email,
    COALESCE(
        TRIM(b.Business_Mobile_No),
        ''
    ) AS business_mobile_no,
    COALESCE(TRIM(b.Business_Website), '') AS business_website
FROM
    ba_business b
    JOIN (
        -- the listed accounts, plus the same customer's other accounts (same BVN)
        SELECT DISTINCT
            a2.account_no
        FROM
            ba_account l
            JOIN ba_account a2 ON a2.account_no = l.account_no
            -- delete the next line to take ONLY the listed accounts
            OR (
                TRIM(l.bvn) REGEXP '^[0-9]{11}$'
                AND TRIM(a2.bvn) = TRIM(l.bvn)
            )
        WHERE
            l.account_no IN ('1100191116', '1100185179')
            AND a2.status = 'ACTIVE'
            AND TRIM(a2.account_no) REGEXP '^[0-9]{10}$'
    ) pk ON pk.account_no = b.Primary_Account_No
    JOIN ba_account a ON a.account_no = b.Primary_Account_No
    AND a.status = 'ACTIVE'
    AND TRIM(a.account_no) REGEXP '^[0-9]{10}$'
WHERE
    NULLIF(TRIM(b.Business_Code), '') IS NOT NULL
ORDER BY b.Id;