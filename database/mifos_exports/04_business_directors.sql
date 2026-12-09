-- ============================================================================
-- 04  Migrate Business Directors from CSV
-- Run only after 03: business_code must already exist as
-- business_applications.serial_number.  Only directors of businesses that 03
-- exports are included.
--
-- dateofbirth: dateOfBirth is empty in the source and date_of_birth holds
-- corrupt years (0009, 0031 …), so anything before 1900 is blanked.
-- ============================================================================
SELECT
    TRIM(d.business_code)                                                      AS business_code,
    COALESCE(TRIM(d.Firstname), '')                                            AS firstname,
    COALESCE(TRIM(d.Lastname), '')                                             AS lastname,
    COALESCE(TRIM(d.Middlename), '')                                           AS middlename,
    COALESCE(TRIM(d.email), '')                                                AS email,
    COALESCE(TRIM(d.mobile_no), '')                                            AS mobile_no,
    COALESCE(d.share_percent, '')                                              AS share_percent,
    CASE
        WHEN d.dateOfBirth >= '1900-01-01'   THEN DATE_FORMAT(d.dateOfBirth, '%Y-%m-%d')
        WHEN d.date_of_birth >= '1900-01-01' THEN DATE_FORMAT(d.date_of_birth, '%Y-%m-%d')
        ELSE ''
    END                                                                        AS dateofbirth,
    COALESCE(TRIM(d.Gender), '')                                               AS gender,
    IF(TRIM(d.bvn) REGEXP '^[0-9]{11}$', TRIM(d.bvn), '')                      AS bvn,
    COALESCE(TRIM(d.address), '')                                              AS address
FROM ba_business_directors d
JOIN ba_business b
  ON TRIM(b.Business_Code) = TRIM(d.business_code)
JOIN ba_account a
  ON a.account_no = b.Primary_Account_No
 AND a.status = 'ACTIVE'
 AND TRIM(a.account_no) REGEXP '^[0-9]{10}$'
ORDER BY d.id;
