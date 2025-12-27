-- Create Sample Users for Testing
-- Migration 007: Add sample faculty and student users

-- Insert sample faculty user
INSERT INTO `tbluser` (`username`, `email`, `password_hash`, `first_name`, `last_name`, `role_id`, `instructor_id`) VALUES
('faculty', 'faculty@enrollment.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John', 'Faculty', 2, 1);

-- Insert sample student user  
INSERT INTO `tbluser` (`username`, `email`, `password_hash`, `first_name`, `last_name`, `role_id`, `student_id`) VALUES
('student', 'student@enrollment.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jane', 'Student', 3, 1);