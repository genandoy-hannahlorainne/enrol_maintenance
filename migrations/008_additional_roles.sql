-- Additional User Roles
-- Migration 008: Add more user roles for the system

-- Insert additional roles
INSERT INTO `tblrole` (`role_name`, `role_description`, `permissions`) VALUES
('registrar', 'Registrar Office Staff', '["view_students", "manage_students", "view_courses", "manage_courses", "view_sections", "manage_sections", "view_enrollments", "manage_enrollments", "view_programs", "manage_programs", "view_terms", "manage_terms", "view_reports"]'),
('department_head', 'Department Head', '["view_students", "view_courses", "manage_courses", "view_sections", "manage_sections", "view_enrollments", "view_instructors", "manage_instructors", "view_departments", "view_programs", "view_reports"]'),
('teaching_assistant', 'Teaching Assistant', '["view_students", "view_courses", "view_sections", "view_enrollments", "view_reports"]'),
('academic_advisor', 'Academic Advisor', '["view_students", "manage_students", "view_courses", "view_sections", "view_enrollments", "manage_enrollments", "view_programs", "view_reports"]'),
('guest', 'Guest User', '["view_courses", "view_programs"]');

-- Insert sample users for different roles
-- Password for all sample users: password123

-- Registrar user
INSERT INTO `tbluser` (`username`, `email`, `password_hash`, `first_name`, `last_name`, `role_id`) VALUES
('registrar', 'registrar@enrollment.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jane', 'Registrar', 
    (SELECT role_id FROM tblrole WHERE role_name = 'registrar'));

-- Department Head user
INSERT INTO `tbluser` (`username`, `email`, `password_hash`, `first_name`, `last_name`, `role_id`) VALUES
('depthead', 'depthead@enrollment.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Dr. Robert', 'Johnson', 
    (SELECT role_id FROM tblrole WHERE role_name = 'department_head'));

-- Teaching Assistant user
INSERT INTO `tbluser` (`username`, `email`, `password_hash`, `first_name`, `last_name`, `role_id`) VALUES
('ta_assistant', 'ta@enrollment.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sarah', 'Assistant', 
    (SELECT role_id FROM tblrole WHERE role_name = 'teaching_assistant'));

-- Academic Advisor user
INSERT INTO `tbluser` (`username`, `email`, `password_hash`, `first_name`, `last_name`, `role_id`) VALUES
('advisor', 'advisor@enrollment.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Maria', 'Advisor', 
    (SELECT role_id FROM tblrole WHERE role_name = 'academic_advisor'));

-- Guest user
INSERT INTO `tbluser` (`username`, `email`, `password_hash`, `first_name`, `last_name`, `role_id`) VALUES
('guest', 'guest@enrollment.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Guest', 'User', 
    (SELECT role_id FROM tblrole WHERE role_name = 'guest'));