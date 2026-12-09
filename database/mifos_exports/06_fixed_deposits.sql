-- ============================================================================
-- 06  Migrate Fixed Deposits from CSV (Mifos)
-- Run only after 01: source_account must be a migrated savings account.
--
-- Renames the importer needs (it reads these exact headers):
--   Rate          -> interest_rate   (the source interest_rate column is 0 everywhere)
--   Duration      -> duration
--   witholding_tax-> withholding_tax (source misspelling; a PERCENTAGE, as-is)
--   penalty_fee   -> penalty_rate
--   rollover 0/1  -> no_rollover / roll_over_with_interest
--   expected_interest 0 -> blank (not known, rather than "zero interest")
-- fd_account_no is built by the importer as MIFOS-FD-{id}, so re-runs skip.
-- Active rows get a catch-up accrual up to last_accrued_interest.
-- ============================================================================
SELECT
    d.id                                                                       AS id,
    TRIM(d.source_account)                                                     AS source_account,
    COALESCE(TRIM(d.Status), '')                                               AS status,
    COALESCE(d.amount, '')                                                     AS amount,
    COALESCE(DATE_FORMAT(d.created_date, '%Y-%m-%d'), '')                      AS created_date,
    COALESCE(DATE_FORMAT(d.maturity_date, '%Y-%m-%d'), '')                     AS maturity_date,
    COALESCE(d.Rate, '')                                                       AS interest_rate,
    COALESCE(d.Duration, '')                                                   AS duration,
    COALESCE(TRIM(d.interest_type), '')                                        AS interest_type,
    IF(d.rollover = 1, 'roll_over_with_interest', 'no_rollover')               AS rollover,
    COALESCE(NULLIF(d.expected_interest, 0), '')                               AS expected_interest,
    COALESCE(d.interest_accrued, '')                                           AS interest_accrued,
    COALESCE(d.witholding_tax, '')                                             AS withholding_tax,
    COALESCE(d.penalty_fee, '')                                                AS penalty_rate,
    COALESCE(DATE_FORMAT(d.last_accrued_interest, '%Y-%m-%d'), '')             AS last_accrued_interest,
    COALESCE(TRIM(d.plan_name), '')                                            AS plan_name,
    COALESCE(TRIM(d.funding_source_type), '')                                  AS funding_source_type,
    COALESCE(TRIM(d.document_url), '')                                         AS document_url,
    COALESCE(TRIM(d.payment_stage), '')                                        AS payment_stage,
    COALESCE(TRIM(d.request_status), '')                                       AS request_status,
    COALESCE(TRIM(d.created_by), '')                                           AS created_by
FROM ba_deposit d
JOIN ba_account a
  ON a.account_no = d.source_account
 AND a.status = 'ACTIVE'
 AND TRIM(a.account_no) REGEXP '^[0-9]{10}$'
ORDER BY d.id;
