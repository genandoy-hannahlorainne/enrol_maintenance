-- Add columns for irregular enrollment tracking
-- Run this SQL script in your database to enable irregular enrollment functionality

ALTER TABLE `tblenrollment` 
ADD COLUMN `is_irregular` TINYINT(1) DEFAULT 0 COMMENT 'Flag: 1 = irregular enrollment, 0 = regular enrollment',
ADD COLUMN `irregular_courses` TEXT DEFAULT NULL COMMENT 'Comma-separated list of course IDs for irregular students';

-- Update existing records to have is_irregular = 0 (regular) by default
UPDATE `tblenrollment` SET `is_irregular` = 0 WHERE `is_irregular` IS NULL;
