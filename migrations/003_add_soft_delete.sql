-- Add deleted_at column to all tables for soft delete functionality
-- This migration adds a deleted_at timestamp column to track when records are soft deleted

-- Add deleted_at column to tblstudent
ALTER TABLE tblstudent ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL;

-- Add deleted_at column to tblinstructor  
ALTER TABLE tblinstructor ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL;

-- Add deleted_at column to tblcourse
ALTER TABLE tblcourse ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL;

-- Add deleted_at column to tblprogram
ALTER TABLE tblprogram ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL;

-- Add deleted_at column to tbldepartment
ALTER TABLE tbldepartment ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL;

-- Add deleted_at column to tblroom
ALTER TABLE tblroom ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL;

-- Add deleted_at column to tblterm
ALTER TABLE tblterm ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL;

-- Add deleted_at column to tblsection
ALTER TABLE tblsection ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL;

-- Add deleted_at column to tblenrollment
ALTER TABLE tblenrollment ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL;

-- Add deleted_at column to tblcourseprerequisite
ALTER TABLE tblcourseprerequisite ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL;
