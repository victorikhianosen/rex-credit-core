-- 08_transactions — selected accounts only. Same columns/rules as ../08_transactions.sql.
-- MySQL 5.7 compatible (no CTEs).  Edit the account list inside the `pk`
-- subquery — it appears once; keep the numbers quoted (account_no is text).
SELECT
    TRIM(t.Tran_Ref_No) AS tran_ref_no,
    TRIM(t.Account_No) AS account_no,
    '000' AS payment_rsp_code,
    UPPER(TRIM(t.cr_dr)) AS cr_dr,
    t.Amount AS amount,
    CASE
        WHEN t.Tran_Date IS NULL THEN DATE_FORMAT(
            t.Created_Date,
            '%Y-%m-%d %H:%i:%s'
        )
        ELSE CONCAT(
            DATE_FORMAT(t.Tran_Date, '%Y-%m-%d'),
            ' ',
            COALESCE(
                DATE_FORMAT(t.Created_Date, '%H:%i:%s'),
                '00:00:00'
            )
        )
    END AS tran_date,
    COALESCE(
        NULLIF(TRIM(t.Tran_Desc), ''),
        NULLIF(TRIM(t.narration), ''),
        ''
    ) AS tran_desc,
    'success' AS status,
    COALESCE(TRIM(t.card_no), '') AS card_no,
    COALESCE(
        DATE_FORMAT(t.Value_Date, '%Y-%m-%d'),
        ''
    ) AS value_date,
    COALESCE(TRIM(t.Notes), '') AS notes,
    COALESCE(
        DATE_FORMAT(
            t.Created_Date,
            '%Y-%m-%d %H:%i:%s'
        ),
        ''
    ) AS created_date,
    COALESCE(
        NULLIF(TRIM(t.geo_location), ''),
        NULLIF(TRIM(t.GeoLocation), ''),
        ''
    ) AS geo_location,
    COALESCE(
        TRIM(t.beneficiary_account),
        ''
    ) AS beneficiary_account,
    COALESCE(TRIM(t.beneficiary_name), '') AS beneficiary_name,
    COALESCE(TRIM(t.sender_name), '') AS sender_name,
    COALESCE(TRIM(t.Debit_Account), '') AS sender_account,
    COALESCE(TRIM(t.Channel_Type), '') AS channel_type
FROM
    ba_account_trans t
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
    ) pk ON pk.account_no = t.Account_No
    JOIN ba_account a ON a.account_no = t.Account_No
    AND a.status = 'ACTIVE'
    AND TRIM(a.account_no) REGEXP '^[0-9]{10}$'
WHERE
    t.Payment_Rsp_Code IN ('000', '00')
    AND LOWER(TRIM(t.status)) IN ('success', 'successful')
    AND UPPER(TRIM(t.cr_dr)) IN ('C', 'D')
ORDER BY t.ID;