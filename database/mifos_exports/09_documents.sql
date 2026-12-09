-- ============================================================================
-- 09  Migrate Documents from CSV (Mifos)
-- Run 09 as a DRY RUN first (it also checks every file is reachable), then for
-- real.  Run only after 01, 02 and 03 have finished: documents attach to
-- borrowers and business applications those steps created.
--
-- One row per legacy file:
--   - every ba_documents row that has a document_path; and
--   - every ba_user_profiles.photo_link (document_type PROFILE_PHOTO -> borrowers.photo)
--     whose username owns an account.
-- Left out: the literal ".com" photo_links, and files on dev/placeholder hosts
-- (baascoredevs3, productlogos, yourstorage.com, example.com).  ba_documents
-- rows held only as a `data` blob are migrated by the one-off command
-- `php artisan mifos:migrate-document-blobs <user-id>` instead.
--
-- source_kind tells the importer where to read the file:
--   url           full URL (legacy-bucket URLs are read through the credentialed disk)
--   s3_key        bare key in the legacy bucket (MIFOS_LEGACY_AWS_*)
--   legacy_upload "uploads/..." path on the legacy app (MIFOS_LEGACY_UPLOADS_BASE_URL)
-- owner_account_nos: every account the document's owner holds, "|"-separated —
-- used when the document carries no account_no of its own.
-- MySQL 5.7 compatible (no CTEs, window functions or REGEXP_REPLACE).
-- ============================================================================
SELECT x.*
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
ORDER BY x.legacy_ref;
