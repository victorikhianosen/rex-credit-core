-- ============================================================================
-- 02  Backfill Borrower KYC Details from CSV (Mifos)
--     FILE A (account-owner file) = the CSV exported by 01, unchanged.
--     FILE B (profile file)       = this query.
-- Run 02 as a DRY RUN first, then for real.  Run only after 01 has finished.
--
-- Only profiles whose username owns a migrated account — staff/admin logins
-- and orphan profiles are left out so the importer's email/phone fallback can
-- never attach their data to the wrong borrower.
--
-- Cleaning: gender typos normalised; dob blanked unless 1920-01-01 .. 16 years
-- ago; bvn / NIN only when exactly 11 digits; photo only when it is a URL.
-- The importer only ever fills EMPTY borrower fields.
-- ============================================================================
SELECT
    TRIM(p.username)                                                           AS username,
    COALESCE(TRIM(p.customer_id), '')                                          AS customer_id,
    COALESCE(TRIM(p.email), '')                                                AS email,
    COALESCE(TRIM(p.mobile_no), '')                                            AS mobile_no,
    COALESCE(TRIM(p.firstname), '')                                            AS firstname,
    COALESCE(TRIM(p.lastname), '')                                             AS lastname,
    COALESCE(TRIM(p.middlename), '')                                           AS middlename,
    CASE LOWER(TRIM(p.gender))
        WHEN 'male'   THEN 'Male'
        WHEN 'make'   THEN 'Male'
        WHEN 'female' THEN 'Female'
        WHEN 'femel'  THEN 'Female'
        WHEN 'femele' THEN 'Female'
        ELSE ''
    END                                                                        AS gender,
    COALESCE(TRIM(p.address), '')                                             AS address,
    COALESCE(TRIM(p.residential_address), '')                                 AS residential_address,
    COALESCE(TRIM(p.city), '')                                                AS city,
    COALESCE(TRIM(p.state), '')                                               AS state,
    COALESCE(TRIM(p.lga), '')                                                 AS lga,
    IF(p.dob BETWEEN '1920-01-01' AND CURDATE() - INTERVAL 16 YEAR,
       DATE_FORMAT(p.dob, '%Y-%m-%d'), '')                                     AS dob,
    IF(TRIM(p.bvn) REGEXP '^[0-9]{11}$', TRIM(p.bvn), '')                      AS bvn,
    IF(UPPER(TRIM(p.identity_type)) = 'NIN' AND TRIM(p.identity_no) REGEXP '^[0-9]{11}$',
       'NIN', '')                                                              AS identity_type,
    IF(UPPER(TRIM(p.identity_type)) = 'NIN' AND TRIM(p.identity_no) REGEXP '^[0-9]{11}$',
       TRIM(p.identity_no), '')                                                AS identity_no,
    IF(TRIM(p.photo_link) LIKE 'http%', TRIM(p.photo_link), '')                AS photo_link
FROM ba_user_profiles p
WHERE EXISTS (
    SELECT 1
    FROM ba_account a
    WHERE TRIM(a.account_owner_id) = TRIM(p.username)
      AND a.status = 'ACTIVE'
      AND TRIM(a.account_no) REGEXP '^[0-9]{10}$'
)
ORDER BY p.id;
