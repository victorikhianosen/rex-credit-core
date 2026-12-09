-- 06_fixed_deposits — selected accounts only. Same columns/rules as ../06_fixed_deposits.sql.
-- MySQL 5.7 compatible (no CTEs).  Edit the account list inside the `pk`
-- subquery — it appears once; keep the numbers quoted (account_no is text).
SELECT
    d.id AS id,
    TRIM(d.source_account) AS source_account,
    COALESCE(TRIM(d.Status), '') AS status,
    COALESCE(d.amount, '') AS amount,
    COALESCE(
        DATE_FORMAT(d.created_date, '%Y-%m-%d'),
        ''
    ) AS created_date,
    COALESCE(
        DATE_FORMAT(d.maturity_date, '%Y-%m-%d'),
        ''
    ) AS maturity_date,
    COALESCE(d.Rate, '') AS interest_rate,
    COALESCE(d.Duration, '') AS duration,
    COALESCE(TRIM(d.interest_type), '') AS interest_type,
    IF(
        d.rollover = 1,
        'roll_over_with_interest',
        'no_rollover'
    ) AS rollover,
    COALESCE(
        NULLIF(d.expected_interest, 0),
        ''
    ) AS expected_interest,
    COALESCE(d.interest_accrued, '') AS interest_accrued,
    COALESCE(d.witholding_tax, '') AS withholding_tax,
    COALESCE(d.penalty_fee, '') AS penalty_rate,
    COALESCE(
        DATE_FORMAT(
            d.last_accrued_interest,
            '%Y-%m-%d'
        ),
        ''
    ) AS last_accrued_interest,
    COALESCE(TRIM(d.plan_name), '') AS plan_name,
    COALESCE(
        TRIM(d.funding_source_type),
        ''
    ) AS funding_source_type,
    COALESCE(TRIM(d.document_url), '') AS document_url,
    COALESCE(TRIM(d.payment_stage), '') AS payment_stage,
    COALESCE(TRIM(d.request_status), '') AS request_status,
    COALESCE(TRIM(d.created_by), '') AS created_by
FROM
    ba_deposit d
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
    ) pk ON pk.account_no = d.source_account
    JOIN ba_account a ON a.account_no = d.source_account
    AND a.status = 'ACTIVE'
    AND TRIM(a.account_no) REGEXP '^[0-9]{10}$'
ORDER BY d.id;