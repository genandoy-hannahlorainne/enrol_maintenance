-- Adjust foreign keys to allow deleting parents without errors
-- Strategy:
-- - Use ON DELETE SET NULL where child columns are nullable (keeps history)
-- - Use ON DELETE CASCADE for pure link tables (e.g., prerequisites)

USE `db_enrollment`;

-- tblcourse.dept_id → SET NULL
ALTER TABLE `tblcourse` DROP FOREIGN KEY `tblcourse_ibfk_1`;
ALTER TABLE `tblcourse`
  ADD CONSTRAINT `tblcourse_ibfk_1`
  FOREIGN KEY (`dept_id`) REFERENCES `tbldepartment`(`dept_id`)
  ON DELETE SET NULL ON UPDATE RESTRICT;

-- tblinstructor.dept_id → SET NULL
ALTER TABLE `tblinstructor` DROP FOREIGN KEY `tblinstructor_ibfk_1`;
ALTER TABLE `tblinstructor`
  ADD CONSTRAINT `tblinstructor_ibfk_1`
  FOREIGN KEY (`dept_id`) REFERENCES `tbldepartment`(`dept_id`)
  ON DELETE SET NULL ON UPDATE RESTRICT;

-- tblprogram.dept_id → SET NULL
ALTER TABLE `tblprogram` DROP FOREIGN KEY `tblprogram_ibfk_1`;
ALTER TABLE `tblprogram`
  ADD CONSTRAINT `tblprogram_ibfk_1`
  FOREIGN KEY (`dept_id`) REFERENCES `tbldepartment`(`dept_id`)
  ON DELETE SET NULL ON UPDATE RESTRICT;

-- tblstudent.program_id → SET NULL
ALTER TABLE `tblstudent` DROP FOREIGN KEY `tblstudent_ibfk_1`;
ALTER TABLE `tblstudent`
  ADD CONSTRAINT `tblstudent_ibfk_1`
  FOREIGN KEY (`program_id`) REFERENCES `tblprogram`(`program_id`)
  ON DELETE SET NULL ON UPDATE RESTRICT;

-- tblsection FKs → SET NULL
ALTER TABLE `tblsection` DROP FOREIGN KEY `tblsection_ibfk_1`, DROP FOREIGN KEY `tblsection_ibfk_2`, DROP FOREIGN KEY `tblsection_ibfk_3`, DROP FOREIGN KEY `tblsection_ibfk_4`;
ALTER TABLE `tblsection`
  ADD CONSTRAINT `tblsection_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `tblcourse`(`course_id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `tblsection_ibfk_2` FOREIGN KEY (`term_id`) REFERENCES `tblterm`(`term_id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `tblsection_ibfk_3` FOREIGN KEY (`instructor_id`) REFERENCES `tblinstructor`(`instructor_id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `tblsection_ibfk_4` FOREIGN KEY (`room_id`) REFERENCES `tblroom`(`room_id`) ON DELETE SET NULL ON UPDATE RESTRICT;

-- tblenrollment FKs → SET NULL
ALTER TABLE `tblenrollment` DROP FOREIGN KEY `tblenrollment_ibfk_1`, DROP FOREIGN KEY `tblenrollment_ibfk_2`;
ALTER TABLE `tblenrollment`
  ADD CONSTRAINT `tblenrollment_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `tblstudent`(`student_id`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `tblenrollment_ibfk_2` FOREIGN KEY (`section_id`) REFERENCES `tblsection`(`section_id`) ON DELETE SET NULL ON UPDATE RESTRICT;

-- tblcourseprerequisite (link table) → CASCADE
ALTER TABLE `tblcourseprerequisite` DROP FOREIGN KEY `tblcourseprerequisite_ibfk_1`, DROP FOREIGN KEY `tblcourseprerequisite_ibfk_2`;
ALTER TABLE `tblcourseprerequisite`
  ADD CONSTRAINT `tblcourseprerequisite_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `tblcourse`(`course_id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  ADD CONSTRAINT `tblcourseprerequisite_ibfk_2` FOREIGN KEY (`prereq_course_id`) REFERENCES `tblcourse`(`course_id`) ON DELETE CASCADE ON UPDATE RESTRICT;


