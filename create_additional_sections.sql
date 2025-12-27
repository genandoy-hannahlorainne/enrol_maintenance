-- Create sections for other programs
-- This will allow existing students from other programs to see and enroll in courses

-- DOMT (Diploma in Office Management Technology) sections
-- Assuming DOMT students need basic office management courses

-- Sample DOMT-1 sections (1st year)
INSERT INTO tblsection (section_code, course_id, term_id, instructor_id, day_pattern, start_time, end_time, room_id, max_capacity) VALUES
('DOMT-1', 41, 1, 14, 'Monday', '08:00:00', '11:00:00', 27, 30),  -- Keyboarding
('DOMT-1', 31, 1, 11, 'Tuesday', '08:00:00', '11:00:00', 18, 30), -- Understanding the Self
('DOMT-1', 39, 1, 15, 'Wednesday', '08:00:00', '11:00:00', 18, 30), -- Mathematics
('DOMT-1', 40, 1, 16, 'Thursday', '08:00:00', '11:00:00', 18, 30); -- Purposive Communication

-- Sample DOMT-2 sections (2nd year)
INSERT INTO tblsection (section_code, course_id, term_id, instructor_id, day_pattern, start_time, end_time, room_id, max_capacity) VALUES
('DOMT-2', 29, 1, 14, 'Monday', '13:00:00', '16:00:00', 27, 30),   -- Technopreneurship
('DOMT-2', 32, 1, 11, 'Tuesday', '13:00:00', '16:00:00', 18, 30),  -- Science, Technology and Society
('DOMT-2', 35, 1, 15, 'Wednesday', '13:00:00', '16:00:00', 18, 30), -- PATHFIT 2
('DOMT-2', 30, 1, 16, 'Thursday', '13:00:00', '16:00:00', 18, 30);  -- CWTS 2

-- Sample DOMT-3 sections (3rd year) - for Irish Gallaza
INSERT INTO tblsection (section_code, course_id, term_id, instructor_id, day_pattern, start_time, end_time, room_id, max_capacity) VALUES
('DOMT-3', 13, 1, 14, 'Monday', '09:00:00', '12:00:00', 27, 25),    -- Information Management
('DOMT-3', 29, 1, 14, 'Tuesday', '09:00:00', '12:00:00', 27, 25),   -- Technopreneurship
('DOMT-3', 23, 1, 11, 'Wednesday', '09:00:00', '12:00:00', 18, 25), -- Social and Professional Issues
('DOMT-3', 19, 1, 15, 'Thursday', '09:00:00', '12:00:00', 18, 25);  -- PATHFIT 4

-- BSIT (Bachelor of Science in Information Technology) sections
-- Sample BSIT-1 sections (1st year)
INSERT INTO tblsection (section_code, course_id, term_id, instructor_id, day_pattern, start_time, end_time, room_id, max_capacity) VALUES
('BSIT-1', 36, 1, 7, 'Monday', '07:30:00', '10:30:00', 2, 40),     -- Introduction to Computing
('BSIT-1', 37, 1, 1, 'Tuesday', '07:30:00', '10:30:00', 2, 40),    -- Computer Programming 1
('BSIT-1', 39, 1, 15, 'Wednesday', '07:30:00', '10:30:00', 3, 40), -- Mathematics
('BSIT-1', 43, 1, 15, 'Thursday', '07:30:00', '10:30:00', 3, 40);  -- PATHFIT 1

-- Sample BSIT-2 sections (2nd year)
INSERT INTO tblsection (section_code, course_id, term_id, instructor_id, day_pattern, start_time, end_time, room_id, max_capacity) VALUES
('BSIT-2', 27, 1, 2, 'Monday', '10:30:00', '13:30:00', 2, 40),     -- Computer Programming 2
('BSIT-2', 28, 1, 1, 'Tuesday', '10:30:00', '13:30:00', 2, 40),    -- Discrete Structures 1
('BSIT-2', 20, 1, 7, 'Wednesday', '10:30:00', '13:30:00', 3, 40),  -- Data Structures and Algorithms
('BSIT-2', 35, 1, 15, 'Thursday', '10:30:00', '13:30:00', 3, 40);  -- PATHFIT 2

-- Sample BSIT-3 sections (3rd year)
INSERT INTO tblsection (section_code, course_id, term_id, instructor_id, day_pattern, start_time, end_time, room_id, max_capacity) VALUES
('BSIT-3', 12, 1, 2, 'Monday', '13:30:00', '16:30:00', 5, 35),     -- Object Oriented Programming
('BSIT-3', 21, 1, 7, 'Tuesday', '13:30:00', '16:30:00', 5, 35),    -- Operating Systems
('BSIT-3', 22, 1, 1, 'Wednesday', '13:30:00', '16:30:00', 5, 35),  -- Data Communications and Networking
('BSIT-3', 14, 1, 6, 'Thursday', '13:30:00', '16:30:00', 1, 35);   -- Network Administration

-- Sample BSIT-4 sections (4th year)
INSERT INTO tblsection (section_code, course_id, term_id, instructor_id, day_pattern, start_time, end_time, room_id, max_capacity) VALUES
('BSIT-4', 1, 1, 7, 'Monday', '16:30:00', '19:30:00', 1, 30),      -- Advance Programming
('BSIT-4', 2, 1, 1, 'Tuesday', '16:30:00', '19:30:00', 5, 30),     -- Systems Analysis and Design
('BSIT-4', 18, 1, 6, 'Wednesday', '16:30:00', '19:30:00', 1, 30),  -- Systems Administration and Maintenance
('BSIT-4', 17, 1, 4, 'Thursday', '16:30:00', '19:30:00', 5, 30);   -- Business Intelligence

-- Note: Adjust course_id, instructor_id, room_id, and term_id based on your actual data
-- Make sure the instructors and rooms exist in your database
-- You can check available instructors: SELECT * FROM tblinstructor WHERE deleted_at IS NULL;
-- You can check available rooms: SELECT * FROM tblroom WHERE deleted_at IS NULL;
-- You can check available courses: SELECT * FROM tblcourse WHERE deleted_at IS NULL;