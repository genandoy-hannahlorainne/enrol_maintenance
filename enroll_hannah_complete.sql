-- Complete enrollment for user_id=18 (Hannah Lorainne - student_id=14)
-- Year Level: 3, Program: DIT
-- Enroll in all DIT year 3 courses EXCEPT: ITEC 302, ITEC 303, ITEC 304
-- Create sections with blank day_pattern, start_time, end_time, instructor_id

-- First, create a new section for INTE 351 (Systems Analysis and Design) - course_id=42
-- This course is missing from the existing sections
INSERT INTO `tblsection` (`section_id`, `section_code`, `course_id`, `term_id`, `instructor_id`, `day_pattern`, `start_time`, `end_time`, `room_id`, `max_capacity`, `deleted_at`) VALUES
(69, 'DIT 3', 42, 1, NULL, '', '00:00:00', '00:00:00', NULL, 60, NULL);

-- Now enroll student_id=14 in all DIT year 3 sections (62-69)
-- Courses: ITEC 301, COMP 019, COMP 018, COMP 015, COMP 027, COMP 017, COMP 025, INTE 351
INSERT INTO `tblenrollment` (`student_id`, `section_id`, `date_enrolled`, `status`, `letter_grade`, `is_irregular`, `irregular_courses`, `deleted_at`) VALUES
(14, 62, CURDATE(), 'Enrolled', NULL, 0, NULL, NULL),  -- ITEC 301 (Advance Programming)
(14, 63, CURDATE(), 'Enrolled', NULL, 0, NULL, NULL),  -- COMP 019 (Applications Development)
(14, 64, CURDATE(), 'Enrolled', NULL, 0, NULL, NULL),  -- COMP 018 (Database Administration)
(14, 65, CURDATE(), 'Enrolled', NULL, 0, NULL, NULL),  -- COMP 015 (Fundamentals of Research)
(14, 66, CURDATE(), 'Enrolled', NULL, 0, NULL, NULL),  -- COMP 027 (Mobile Application Development)
(14, 67, CURDATE(), 'Enrolled', NULL, 0, NULL, NULL),  -- COMP 017 (Multimedia)
(14, 68, CURDATE(), 'Enrolled', NULL, 0, NULL, NULL),  -- COMP 025 (Project Management)
(14, 69, CURDATE(), 'Enrolled', NULL, 0, NULL, NULL);  -- INTE 351 (Systems Analysis and Design)

-- Verify all enrollments
SELECT 
    e.enrollment_id,
    s.student_id,
    CONCAT(s.first_name, ' ', s.last_name) as student_name,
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
