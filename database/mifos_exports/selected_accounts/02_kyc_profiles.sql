-- 02_kyc_profiles — selected accounts only. Same columns/rules as ../02_kyc_profiles.sql.
-- MySQL 5.7 compatible (no CTEs).  Edit the account list inside the `pk`
-- subquery — it appears once; keep the numbers quoted (account_no is text).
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
    WHERE TRIM(a.account_owner_id) = TRIM(p.username)
      AND a.status = 'ACTIVE'
      AND TRIM(a.account_no) REGEXP '^[0-9]{10}$'
)
ORDER BY p.id;
