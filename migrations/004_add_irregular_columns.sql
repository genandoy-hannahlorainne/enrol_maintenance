-- Add columns to track irregular enrollments
ALTER TABLE `tblenrollment`
  ADD COLUMN `is_irregular` TINYINT(1) NOT NULL DEFAULT 0 AFTER `letter_grade`,
  ADD COLUMN `irregular_courses` TEXT NULL AFTER `is_irregular`;
