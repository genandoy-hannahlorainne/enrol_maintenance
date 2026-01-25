-- Enroll student_id=14 (Hannah Lorainne Genandoy) in all available sections
-- NOTE: user_id=18 is linked to student_id=14, not student_id=18
-- Sections available: 62, 63, 64, 65, 66, 67, 68

INSERT INTO `tblenrollment` (`student_id`, `section_id`, `date_enrolled`, `status`, `letter_grade`, `is_irregular`, `irregular_courses`, `deleted_at`) VALUES
(14, 62, CURDATE(), 'Enrolled', NULL, 0, NULL, NULL),
(14, 63, CURDATE(), 'Enrolled', NULL, 0, NULL, NULL),
(14, 64, CURDATE(), 'Enrolled', NULL, 0, NULL, NULL),
(14, 65, CURDATE(), 'Enrolled', NULL, 0, NULL, NULL),
(14, 66, CURDATE(), 'Enrolled', NULL, 0, NULL, NULL),
(14, 67, CURDATE(), 'Enrolled', NULL, 0, NULL, NULL),
(14, 68, CURDATE(), 'Enrolled', NULL, 0, NULL, NULL);

-- Verify enrollment
SELECT 
    e.enrollment_id,
    s.student_id,
    s.first_name,
    s.last_name,
    sec.section_id,
    sec.section_code,
    c.course_code,
    c.course_title,
    e.date_enrolled,
    e.status
FROM tblenrollment e
JOIN tblstudent s ON e.student_id = s.student_id
JOIN tblsection sec ON e.section_id = sec.section_id
JOIN tblcourse c ON sec.course_id = c.course_id
WHERE s.student_id = 14
ORDER BY sec.section_id;
