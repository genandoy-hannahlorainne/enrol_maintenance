-- Make integer primary keys AUTO_INCREMENT across core tables
-- Run this in phpMyAdmin or MySQL client against db_enrollment

USE `db_enrollment`;

-- tbldepartment
ALTER TABLE `tbldepartment`
  MODIFY `dept_id` INT(11) NOT NULL AUTO_INCREMENT;
SET @next := (SELECT IFNULL(MAX(`dept_id`),0)+1 FROM `tbldepartment`);
SET @sql := CONCAT('ALTER TABLE `tbldepartment` AUTO_INCREMENT=', @next);
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- tblcourse
ALTER TABLE `tblcourse`
  MODIFY `course_id` INT(11) NOT NULL AUTO_INCREMENT;
SET @next := (SELECT IFNULL(MAX(`course_id`),0)+1 FROM `tblcourse`);
SET @sql := CONCAT('ALTER TABLE `tblcourse` AUTO_INCREMENT=', @next);
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- tblinstructor
ALTER TABLE `tblinstructor`
  MODIFY `instructor_id` INT(11) NOT NULL AUTO_INCREMENT;
SET @next := (SELECT IFNULL(MAX(`instructor_id`),0)+1 FROM `tblinstructor`);
SET @sql := CONCAT('ALTER TABLE `tblinstructor` AUTO_INCREMENT=', @next);
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- tblprogram
ALTER TABLE `tblprogram`
  MODIFY `program_id` INT(11) NOT NULL AUTO_INCREMENT;
SET @next := (SELECT IFNULL(MAX(`program_id`),0)+1 FROM `tblprogram`);
SET @sql := CONCAT('ALTER TABLE `tblprogram` AUTO_INCREMENT=', @next);
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- tblroom
ALTER TABLE `tblroom`
  MODIFY `room_id` INT(11) NOT NULL AUTO_INCREMENT;
SET @next := (SELECT IFNULL(MAX(`room_id`),0)+1 FROM `tblroom`);
SET @sql := CONCAT('ALTER TABLE `tblroom` AUTO_INCREMENT=', @next);
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- tblterm
ALTER TABLE `tblterm`
  MODIFY `term_id` INT(11) NOT NULL AUTO_INCREMENT;
SET @next := (SELECT IFNULL(MAX(`term_id`),0)+1 FROM `tblterm`);
SET @sql := CONCAT('ALTER TABLE `tblterm` AUTO_INCREMENT=', @next);
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- tblstudent
ALTER TABLE `tblstudent`
  MODIFY `student_id` INT(11) NOT NULL AUTO_INCREMENT;
SET @next := (SELECT IFNULL(MAX(`student_id`),0)+1 FROM `tblstudent`);
SET @sql := CONCAT('ALTER TABLE `tblstudent` AUTO_INCREMENT=', @next);
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- tblsection
ALTER TABLE `tblsection`
  MODIFY `section_id` INT(11) NOT NULL AUTO_INCREMENT;
SET @next := (SELECT IFNULL(MAX(`section_id`),0)+1 FROM `tblsection`);
SET @sql := CONCAT('ALTER TABLE `tblsection` AUTO_INCREMENT=', @next);
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- tblenrollment
ALTER TABLE `tblenrollment`
  MODIFY `enrollment_id` INT(11) NOT NULL AUTO_INCREMENT;
SET @next := (SELECT IFNULL(MAX(`enrollment_id`),0)+1 FROM `tblenrollment`);
SET @sql := CONCAT('ALTER TABLE `tblenrollment` AUTO_INCREMENT=', @next);
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- IMPORTANT: Do NOT set AUTO_INCREMENT for composite key table `tblcourseprerequisite`
-- (
--   `course_id` INT NOT NULL,
--   `prereq_course_id` INT NOT NULL,
--   PRIMARY KEY (course_id, prereq_course_id)
-- )
-- This table uses a composite key and should not auto-increment.


