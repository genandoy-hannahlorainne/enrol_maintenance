-- Migration: Sync legacy is_deleted flags with deleted_at timestamp
-- Run this after taking a DB backup. This ensures legacy boolean flags reflect the soft-delete timestamp.

USE `db_enrollment`;

-- For tblcourse: set is_deleted = 1 when deleted_at is present, otherwise 0
ALTER TABLE `tblcourse` CHANGE `is_deleted` `is_deleted` TINYINT(1) DEFAULT 0;
UPDATE `tblcourse` SET `is_deleted` = 1 WHERE `deleted_at` IS NOT NULL;
UPDATE `tblcourse` SET `is_deleted` = 0 WHERE `deleted_at` IS NULL;

-- Add similar UPDATE statements for other tables that still have an `is_deleted` column if needed.
-- Example:
-- ALTER TABLE `tblstudent` CHANGE `is_deleted` `is_deleted` TINYINT(1) DEFAULT 0;
-- UPDATE `tblstudent` SET `is_deleted` = 1 WHERE `deleted_at` IS NOT NULL;
-- UPDATE `tblstudent` SET `is_deleted` = 0 WHERE `deleted_at` IS NULL;

-- IMPORTANT: Review and test on a copied DB before running on production.
