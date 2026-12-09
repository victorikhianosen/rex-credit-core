-- 07_target_savings — selected accounts only. Same columns/rules as ../07_target_savings.sql.
-- MySQL 5.7 compatible (no CTEs).  Edit the account list inside the `pk`
-- subquery — it appears once; keep the numbers quoted (account_no is text).
SELECT
    TRIM(s.Source_Account) AS source_account,
    COALESCE(TRIM(s.Plan_Name), '') AS plan_name,
    'Active' AS status,
    COALESCE(TRIM(s.account_no), '') AS account_no,
    COALESCE(
        DATE_FORMAT(
            COALESCE(s.start_date, s.Created_Date),
            '%Y-%m-%d'
        ),
        ''
    ) AS created_date,
    COALESCE(
        DATE_FORMAT(s.Maturity_Date, '%Y-%m-%d'),
        ''
    ) AS maturity_date,
    COALESCE(s.Total_Amount, '') AS total_amount,
    COALESCE(s.Target_Amount, '') AS target_amount,
    COALESCE(s.Initial_Amount, '') AS initial_amount,
    COALESCE(s.Recurring_Amount, '') AS recurring_amount,
    COALESCE(TRIM(s.Frequency), '') AS frequency,
    COALESCE(s.Auto_Save, '') AS auto_save,
    COALESCE(
        DATE_FORMAT(
            s.Next_Saving_Date,
            '%Y-%m-%d'
        ),
        ''
    ) AS next_saving_date,
    COALESCE(
        TRIM(s.Funding_Source_Type),
        ''
    ) AS funding_source_type,
    COALESCE(TRIM(s.Funding_Source_Id), '') AS funding_source_id,
    COALESCE(s.Interest_Rate, '') AS interest_rate,
    COALESCE(s.Interest_Accrued, '') AS interest_accrued,
    COALESCE(
        DATE_FORMAT(
            s.last_accrued_interest,
            '%Y-%m-%d'
        ),
        ''
    ) AS last_accrued_interest,
    COALESCE(s.Witholding_Tax, '') AS withholding_tax,
    COALESCE(s.Penalty_Fee, '') AS penalty_fee,
    COALESCE(s.Amount_Paid_Out, '') AS amount_paid_out
FROM
    ba_savings s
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
    ) pk ON pk.account_no = s.Source_Account
    JOIN ba_account a ON a.account_no = s.Source_Account
    AND a.status = 'ACTIVE'
    AND TRIM(a.account_no) REGEXP '^[0-9]{10}$'
WHERE
    LOWER(TRIM(s.Status)) = 'active'
ORDER BY s.Id;