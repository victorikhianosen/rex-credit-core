-- 09_documents — selected accounts only. Same columns/rules as ../09_documents.sql.
-- MySQL 5.7 compatible (no CTEs).  Edit the account list inside the `pk`
-- subquery — it appears once; keep the numbers quoted (account_no is text).
-- A document is included when its own account, or any account its owner holds,
-- is in the list.
SELECT DISTINCT x.*
FROM (
    SELECT
        CONCAT('ba_documents#', d.id)                                          AS legacy_ref,
        COALESCE(TRIM(d.account_no), '')                                       AS account_no,
        COALESCE((
            SELECT GROUP_CONCAT(DISTINCT TRIM(a.account_no) ORDER BY TRIM(a.account_no) SEPARATOR '|')
            FROM ba_account a
            WHERE a.account_owner_id = d.username
              AND TRIM(a.account_no) REGEXP '^[0-9]{10}$'
        ), '')                                                                 AS owner_account_nos,
        (SELECT COUNT(*) FROM ba_business b
          WHERE TRIM(b.Primary_Account_No) = TRIM(d.account_no)
            AND NULLIF(TRIM(d.account_no), '') IS NOT NULL)                    AS business_count,
        COALESCE(TRIM(d.document_type), '')                                    AS document_type,
        COALESCE(TRIM(d.document_title), '')                                   AS document_title,
        COALESCE(TRIM(d.document_name), '')                                    AS document_name,
        CASE
            WHEN TRIM(d.document_path) LIKE 'http%'    THEN 'url'
            WHEN TRIM(d.document_path) LIKE 'uploads/%' THEN 'legacy_upload'
            ELSE 's3_key'
        END                                                                    AS source_kind,
        TRIM(LEADING '/' FROM TRIM(d.document_path))                           AS source_ref,
        COALESCE(TRIM(d.verified_status), '')                                  AS verified_status,
        COALESCE(DATE_FORMAT(d.verified_date, '%Y-%m-%d %H:%i:%s'), '')        AS verified_date,
        COALESCE(DATE_FORMAT(d.created_date, '%Y-%m-%d %H:%i:%s'), '')         AS created_date
    FROM ba_documents d
    WHERE NULLIF(TRIM(d.document_path), '') IS NOT NULL
      AND TRIM(d.document_path) NOT REGEXP '^https?://(baascoredevs3[.]|productlogos[.]|yourstorage[.]com|example[.]com)'

    UNION ALL

    SELECT
        CONCAT('ba_user_profiles#', p.id),
        '',
        (
            SELECT GROUP_CONCAT(DISTINCT TRIM(a.account_no) ORDER BY TRIM(a.account_no) SEPARATOR '|')
            FROM ba_account a
            WHERE a.account_owner_id = p.username
              AND TRIM(a.account_no) REGEXP '^[0-9]{10}$'
        ),
        0,
        'PROFILE_PHOTO',
        'Profile photo',
        '',
        IF(TRIM(p.photo_link) LIKE 'http%', 'url', 's3_key'),
        TRIM(LEADING '/' FROM TRIM(p.photo_link)),
        '',
        '',
        ''
    FROM ba_user_profiles p
    WHERE NULLIF(TRIM(p.photo_link), '') IS NOT NULL
      AND TRIM(p.photo_link) NOT LIKE '.%'
      AND TRIM(p.photo_link) NOT REGEXP '^https?://(baascoredevs3[.]|productlogos[.]|yourstorage[.]com|example[.]com)'
      AND EXISTS (SELECT 1 FROM ba_account a
                   WHERE a.account_owner_id = p.username
                     AND TRIM(a.account_no) REGEXP '^[0-9]{10}$')
) x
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
        AND TRIM(a2.account_no) REGEXP '^[0-9]{10}$'
) pk ON pk.account_no = x.account_no
     OR FIND_IN_SET(pk.account_no, REPLACE(x.owner_account_nos, '|', ',')) > 0
ORDER BY x.legacy_ref;
