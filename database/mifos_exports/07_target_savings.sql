-- ============================================================================
-- 07  Migrate Target Savings from CSV (Mifos)
-- Run only after 01.  Export at cut-over: interest_accrued and
-- last_accrued_interest move every day.
--
-- Only Active plans — the importer skips every other status anyway.
-- account_no is the REXVAULT… plan number; the importer stores it as
-- fd_account_no and uses it to skip plans already migrated on a re-run.
-- created_date carries the plan's start_date: the importer treats
-- created_date as the start of the plan (interest days count from it).
-- ============================================================================
SELECT
    TRIM(s.Source_Account)                                                     AS source_account,
    COALESCE(TRIM(s.Plan_Name), '')                                            AS plan_name,
    'Active'                                                                   AS status,
    COALESCE(TRIM(s.account_no), '')                                           AS account_no,
    COALESCE(DATE_FORMAT(COALESCE(s.start_date, s.Created_Date), '%Y-%m-%d'), '') AS created_date,
    COALESCE(DATE_FORMAT(s.Maturity_Date, '%Y-%m-%d'), '')                     AS maturity_date,
    COALESCE(s.Total_Amount, '')                                               AS total_amount,
    COALESCE(s.Target_Amount, '')                                              AS target_amount,
    COALESCE(s.Initial_Amount, '')                                             AS initial_amount,
    COALESCE(s.Recurring_Amount, '')                                           AS recurring_amount,
    COALESCE(TRIM(s.Frequency), '')                                            AS frequency,
    COALESCE(s.Auto_Save, '')                                                  AS auto_save,
    COALESCE(DATE_FORMAT(s.Next_Saving_Date, '%Y-%m-%d'), '')                  AS next_saving_date,
    COALESCE(TRIM(s.Funding_Source_Type), '')                                  AS funding_source_type,
    COALESCE(TRIM(s.Funding_Source_Id), '')                                    AS funding_source_id,
    COALESCE(s.Interest_Rate, '')                                              AS interest_rate,
    COALESCE(s.Interest_Accrued, '')                                           AS interest_accrued,
    COALESCE(DATE_FORMAT(s.last_accrued_interest, '%Y-%m-%d'), '')             AS last_accrued_interest,
    COALESCE(s.Witholding_Tax, '')                                             AS withholding_tax,
    COALESCE(s.Penalty_Fee, '')                                                AS penalty_fee,
    COALESCE(s.Amount_Paid_Out, '')                                            AS amount_paid_out
FROM ba_savings s
JOIN ba_account a
  ON a.account_no = s.Source_Account
 AND a.status = 'ACTIVE'
 AND TRIM(a.account_no) REGEXP '^[0-9]{10}$'
WHERE LOWER(TRIM(s.Status)) = 'active'
ORDER BY s.Id;
