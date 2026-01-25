    -- DIT 2 Program Setup Script
    -- This script adds all courses for DIT 2 from First Year First Semester through Second Year Summer Term

    -- ============================================
    -- FIRST YEAR - FIRST SEMESTER
    -- ============================================

    -- ITEC 102 - Basic Computer Hardware Servicing (3.0 units)
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('ITEC 102', 'Basic Computer Hardware Servicing', 3, 2, 3, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- COMP 002 - Computer Programming 1 (3.0 units)
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('COMP 002', 'Computer Programming 1', 3, 2, 3, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- COMP 001 - Introduction to Computing (3.0 units)
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('COMP 001', 'Introduction to Computing', 3, 2, 3, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- ITEC 101 - Keyboarding and Documents Processing with Laboratory (3.0 units)
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('ITEC 101', 'Keyboarding and Documents Processing with Laboratory', 3, 2, 3, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- GEED 004 - Mathematics in the Modern World (3.0 units)
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('GEED 004', 'Mathematics in the Modern World', 3, 3, 0, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- NSTP 001 - National Service Training Program 1 (3.0 units)
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('NSTP 001', 'National Service Training Program 1', 3, 2, 0, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- PATHFIT 1 - Physical Activity Towards Health and Fitness 1 (2.0 units)
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('PATHFIT 1', 'Physical Activity Towards Health and Fitness 1', 2, 2, 0, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- GEED 005 - Purposive Communication (3.0 units)
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('GEED 005', 'Purposive Communication', 3, 3, 0, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- ============================================
    -- FIRST YEAR - SECOND SEMESTER
    -- ============================================

    -- ITEC 104 - Basic Electronics (2.0 units)
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('ITEC 104', 'Basic Electronics', 2, 2, 3, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- COMP 003 - Computer Programming 2 (3.0 units) - Prerequisite: COMP 002
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('COMP 003', 'Computer Programming 2', 3, 2, 3, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- COMP 004 - Discrete Structures 1 (3.0 units) - Prerequisite: GEED 004
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('COMP 004', 'Discrete Structures 1', 3, 3, 0, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- ITEC 103 - Hardware/Software Installation and Maintenance (3.0 units) - Prerequisite: ITEC 102
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('ITEC 103', 'Hardware/Software Installation and Maintenance', 3, 2, 3, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- NSTP 002 - National Service Training Program 2 (3.0 units)
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('NSTP 002', 'National Service Training Program 2', 3, 2, 0, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- PATHFIT 2 - Physical Activity Towards Health and Fitness 2 (2.0 units) - Prerequisite: PATHFIT 1
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('PATHFIT 2', 'Physical Activity Towards Health and Fitness 2', 2, 2, 0, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- GEED 007 - Science, Technology and Society (3.0 units)
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('GEED 007', 'Science, Technology and Society', 3, 3, 0, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- COMP 024 - Technopreneurship (3.0 units)
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('COMP 024', 'Technopreneurship', 3, 3, 0, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- GEED 001 - Understanding the Self (3.0 units)
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('GEED 001', 'Understanding the Self', 3, 3, 0, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- ============================================
    -- SECOND YEAR - FIRST SEMESTER
    -- ============================================

    -- COMP 008 - Data Communications and Networking (3.0 units)
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('COMP 008', 'Data Communications and Networking', 3, 2, 3, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- COMP 006 - Data Structures and Algorithms (3.0 units)
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('COMP 006', 'Data Structures and Algorithms', 3, 2, 3, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- INTE 202 - Integrative Programming and Technologies 1 (3.0 units)
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('INTE 202', 'Integrative Programming and Technologies 1', 3, 2, 3, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- COMP 007 - Operating Systems (3.0 units) - Prerequisite: COMP 001
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('COMP 007', 'Operating Systems', 3, 2, 3, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- PATHFIT 3 - Physical Activity Towards Health and Fitness 3 (2.0 units) - Prerequisite: PATHFIT 2
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('PATHFIT 3', 'Physical Activity Towards Health and Fitness 3', 2, 2, 0, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- INTE 201 - Programming 3 (Structured Programming) (3.0 units) - Prerequisite: COMP 003
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('INTE 201', 'Programming 3 (Structured Programming)', 3, 2, 3, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- COMP 023 - Social and Professional Issues in Computing (3.0 units)
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('COMP 023', 'Social and Professional Issues in Computing', 3, 3, 0, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- ============================================
    -- SECOND YEAR - SECOND SEMESTER
    -- ============================================

    -- COMP 030 - Business Intelligence (3.0 units)
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('COMP 030', 'Business Intelligence', 3, 2, 3, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- COMP 013 - Human Computer Interaction (3.0 units)
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('COMP 013', 'Human Computer Interaction', 3, 3, 0, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- COMP 010 - Information Management (3.0 units)
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('COMP 010', 'Information Management', 3, 2, 3, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- COMP 012 - Network Administration (3.0 units) - Prerequisite: COMP 008
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('COMP 012', 'Network Administration', 3, 3, 0, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- COMP 009 - Object Oriented Programming (3.0 units) - Prerequisite: COMP 003
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('COMP 009', 'Object Oriented Programming', 3, 2, 3, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- PATHFIT 4 - Physical Activity Towards Health and Fitness 4 (2.0 units) - Prerequisite: PATHFIT 3
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('PATHFIT 4', 'Physical Activity Towards Health and Fitness 4', 2, 2, 0, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- COMP 014 - Quantitative Methods with Modeling and Simulation (3.0 units)
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('COMP 014', 'Quantitative Methods with Modeling and Simulation', 3, 2, 3, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- INTE 403 - Systems Administration and Maintenance (3.0 units)
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('INTE 403', 'Systems Administration and Maintenance', 3, 2, 3, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- COMP 016 - Web Development (3.0 units) - Prerequisite: INTE 202
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('COMP 016', 'Web Development', 3, 2, 3, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- ============================================
    -- SECOND YEAR - SUMMER TERM
    -- ============================================

    -- ITEC 201 - Practicum 1 (Junior Programmer 1 & 2 - 300 hours) (3.0 units)
    INSERT INTO `tblcourse` (`course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`) 
    VALUES ('ITEC 201', 'Practicum 1 (Junior Programmer 1 & 2 - 300 hours)', 3, 3, 3, 1)
    ON DUPLICATE KEY UPDATE course_id=LAST_INSERT_ID(course_id);

    -- ============================================
    -- ADD PREREQUISITES
    -- ============================================

    -- COMP 003 requires COMP 002
    INSERT IGNORE INTO `tblcourse_prerequisite` (`course_id`, `prereq_course_id`) 
    SELECT c1.course_id, c2.course_id FROM tblcourse c1, tblcourse c2 
    WHERE c1.course_code = 'COMP 003' AND c2.course_code = 'COMP 002';

    -- COMP 004 requires GEED 004
    INSERT IGNORE INTO `tblcourse_prerequisite` (`course_id`, `prereq_course_id`) 
    SELECT c1.course_id, c2.course_id FROM tblcourse c1, tblcourse c2 
    WHERE c1.course_code = 'COMP 004' AND c2.course_code = 'GEED 004';

    -- ITEC 103 requires ITEC 102
    INSERT IGNORE INTO `tblcourse_prerequisite` (`course_id`, `prereq_course_id`) 
    SELECT c1.course_id, c2.course_id FROM tblcourse c1, tblcourse c2 
    WHERE c1.course_code = 'ITEC 103' AND c2.course_code = 'ITEC 102';

    -- PATHFIT 2 requires PATHFIT 1
    INSERT IGNORE INTO `tblcourse_prerequisite` (`course_id`, `prereq_course_id`) 
    SELECT c1.course_id, c2.course_id FROM tblcourse c1, tblcourse c2 
    WHERE c1.course_code = 'PATHFIT 2' AND c2.course_code = 'PATHFIT 1';

    -- COMP 007 requires COMP 001
    INSERT IGNORE INTO `tblcourse_prerequisite` (`course_id`, `prereq_course_id`) 
    SELECT c1.course_id, c2.course_id FROM tblcourse c1, tblcourse c2 
    WHERE c1.course_code = 'COMP 007' AND c2.course_code = 'COMP 001';

    -- PATHFIT 3 requires PATHFIT 2
    INSERT IGNORE INTO `tblcourse_prerequisite` (`course_id`, `prereq_course_id`) 
    SELECT c1.course_id, c2.course_id FROM tblcourse c1, tblcourse c2 
    WHERE c1.course_code = 'PATHFIT 3' AND c2.course_code = 'PATHFIT 2';

    -- INTE 201 requires COMP 003
    INSERT IGNORE INTO `tblcourse_prerequisite` (`course_id`, `prereq_course_id`) 
    SELECT c1.course_id, c2.course_id FROM tblcourse c1, tblcourse c2 
    WHERE c1.course_code = 'INTE 201' AND c2.course_code = 'COMP 003';

    -- COMP 012 requires COMP 008
    INSERT IGNORE INTO `tblcourse_prerequisite` (`course_id`, `prereq_course_id`) 
    SELECT c1.course_id, c2.course_id FROM tblcourse c1, tblcourse c2 
    WHERE c1.course_code = 'COMP 012' AND c2.course_code = 'COMP 008';

    -- COMP 009 requires COMP 003
    INSERT IGNORE INTO `tblcourse_prerequisite` (`course_id`, `prereq_course_id`) 
    SELECT c1.course_id, c2.course_id FROM tblcourse c1, tblcourse c2 
    WHERE c1.course_code = 'COMP 009' AND c2.course_code = 'COMP 003';

    -- PATHFIT 4 requires PATHFIT 3
    INSERT IGNORE INTO `tblcourse_prerequisite` (`course_id`, `prereq_course_id`) 
    SELECT c1.course_id, c2.course_id FROM tblcourse c1, tblcourse c2 
    WHERE c1.course_code = 'PATHFIT 4' AND c2.course_code = 'PATHFIT 3';

    -- COMP 016 requires INTE 202
    INSERT IGNORE INTO `tblcourse_prerequisite` (`course_id`, `prereq_course_id`) 
    SELECT c1.course_id, c2.course_id FROM tblcourse c1, tblcourse c2 
    WHERE c1.course_code = 'COMP 016' AND c2.course_code = 'INTE 202';




