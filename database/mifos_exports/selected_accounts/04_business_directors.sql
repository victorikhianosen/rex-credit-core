-- 04_business_directors — selected accounts only. Same columns/rules as ../04_business_directors.sql.
-- MySQL 5.7 compatible (no CTEs).  Edit the account list inside the `pk`
-- subquery — it appears once; keep the numbers quoted (account_no is text).
SELECT
    TRIM(d.business_code) AS business_code,
    COALESCE(TRIM(d.Firstname), '') AS firstname,
    COALESCE(TRIM(d.Lastname), '') AS lastname,
    COALESCE(TRIM(d.Middlename), '') AS middlename,
    COALESCE(TRIM(d.email), '') AS email,
    COALESCE(TRIM(d.mobile_no), '') AS mobile_no,
    COALESCE(d.share_percent, '') AS share_percent,
    CASE
        WHEN d.dateOfBirth >= '1900-01-01' THEN DATE_FORMAT(d.dateOfBirth, '%Y-%m-%d')
        WHEN d.date_of_birth >= '1900-01-01' THEN DATE_FORMAT(d.date_of_birth, '%Y-%m-%d')
        ELSE ''
    END AS dateofbirth,
    COALESCE(TRIM(d.Gender), '') AS gender,
    IF(
        TRIM(d.bvn) REGEXP '^[0-9]{11}$',
        TRIM(d.bvn),
        ''
    ) AS bvn,
    COALESCE(TRIM(d.address), '') AS address
FROM
    ba_business_directors d
    JOIN ba_business b ON TRIM(b.Business_Code) = TRIM(d.business_code)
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
ORDER BY d.id;