# Student Enrollment Guide

## How New Users Can Enroll in Courses

This guide explains the complete process for new students to register and enroll in courses.

---

## Step-by-Step Process

### 1. Create Account (Sign Up)

**URL**: `/signup.php`

1. Click "Sign Up" or "Create Account" from the login page
2. Fill in the registration form:
   - **Username**: Choose a unique username (min 3 characters)
   - **Email**: Enter your email address
   - **Password**: Create a password (min 6 characters)
   - **Confirm Password**: Re-enter your password
   - **First Name**: Your first name
   - **Last Name**: Your last name
   - **Role**: Select "Student" from the dropdown

3. Click "Create Account"

**What Happens Behind the Scenes:**
- System creates your user account in `tbluser` table
- System automatically creates a basic student record in `tblstudent` table
- Student record is linked to your user account
- Default values are set:
  - Student Number: Auto-generated (e.g., 2024-XXXX)
  - Year Level: 1 (First Year)
  - Program: Default program (ID: 1)

---

### 2. Update Student Information (Optional but Recommended)

**URL**: `/create_student_record.php` or `/profile.php`

Since the auto-created student record has default values, you should update your information:

1. Navigate to "Create Student Record" or "My Profile"
2. Update the following:
   - **Student Number**: Your official student number
   - **Program**: Select your actual program (BSIT, BSCS, etc.)
   - **Year Level**: Select your current year level (1-4)
   - **Gender**: Select your gender
   - **Birthdate**: Enter your birthdate
   - **Middle Initial**: Optional

3. Click "Save" or "Update"

---

### 3. Access Student Dashboard

**URL**: `/student_dashboard.php`

After logging in, you'll see:
- **Current Enrollments**: Number of courses you're enrolled in
- **Total Units**: Total credit units
- **Year Level**: Your current year
- **Current Term**: Active enrollment term
- **Quick Actions**: Links to enroll in courses, view profile, etc.

---

### 4. Enroll in Courses

**URL**: `/student_enrollment.php`

1. Click "Enroll in Courses" button from dashboard or sidebar
2. You'll see two sections:

#### A. Current Enrollments
- Shows courses you're already enrolled in
- Displays: Course Code, Name, Section, Units, Instructor, Schedule, Room, Status
- You can **Drop** courses here if needed

#### B. Available Courses
- Shows all available course sections for the current term
- Displays: Course Code, Name, Section, Units, Instructor, Schedule, Room, Capacity, Status
- Filter shows courses relevant to your program and year level

3. **To Enroll**:
   - Find the course section you want
   - Check if it's available (not full)
   - Click the "Enroll" button
   - System will:
     - Check if you're already enrolled
     - Check if section is full
     - Enroll you if all checks pass
     - Show success message

4. **To Drop**:
   - Go to "Current Enrollments" section
   - Find the course you want to drop
   - Click "Drop" button
   - Confirm the action
   - Course will be removed from your enrollments

---

## Important Notes

### Enrollment Rules
- ✓ You can only enroll in courses for the **current active term**
- ✓ You cannot enroll in a section that is **full** (at max capacity)
- ✓ You cannot enroll in the **same section twice**
- ✓ System checks capacity before allowing enrollment

### Student Record Requirements
- ✓ You **must have a student record** to enroll in courses
- ✓ Student record is **auto-created** during signup
- ✓ You should **update your information** for accurate records
- ✓ Student record links to your program and year level

### Current System Behavior
- **Auto-Creation**: Student records are automatically created with default values
- **Auto-Linking**: System tries to link existing student records by email/name
- **Smart Enrollment**: Only shows courses for current term
- **Capacity Management**: Prevents over-enrollment in sections

---

## Troubleshooting

### "No student record found"
**Solution**: 
1. Go to `/create_student_record.php`
2. Fill in your student information
3. Click "Create Student Record"

### "Section is full"
**Solution**: 
- Choose a different section of the same course
- Wait for someone to drop the course
- Contact the registrar for assistance

### "You are already enrolled in this section"
**Solution**: 
- Check your "Current Enrollments" section
- You may have already enrolled in this course
- If it's an error, contact the registrar

### "No active enrollment term found"
**Solution**: 
- Contact the registrar
- An active term must be created in the system
- Check `/index.php?table=tblterm` (if you have admin access)

---

## Quick Reference

| Action | URL | Required Role |
|--------|-----|---------------|
| Sign Up | `/signup.php` | None (Public) |
| Login | `/login.php` | None (Public) |
| Student Dashboard | `/student_dashboard.php` | Student |
| Course Enrollment | `/student_enrollment.php` | Student |
| Create Student Record | `/create_student_record.php` | Student |
| Update Profile | `/profile.php` | Any Logged In User |

---

## System Requirements

### For Students to Enroll:
1. ✓ Active user account with "Student" role
2. ✓ Linked student record in `tblstudent` table
3. ✓ Active term in `tblterm` table
4. ✓ Available course sections in `tblsection` table

### Database Tables Involved:
- `tbluser` - User accounts and authentication
- `tblstudent` - Student information and records
- `tblenrollment` - Enrollment records
- `tblsection` - Course sections
- `tblcourse` - Course information
- `tblterm` - Academic terms
- `tblprogram` - Academic programs
- `tblroom` - Room information
- `tblinstructor` - Instructor information

---

## For Administrators

### Setting Up Enrollment:
1. Create academic terms in `tblterm`
2. Create course sections in `tblsection`
3. Assign instructors to sections
4. Set section capacities
5. Activate the current term

### Managing Enrollments:
- View all enrollments: `/index.php?table=tblenrollment`
- Manage students: `/index.php?table=tblstudent`
- Manage sections: `/index.php?table=tblsection`
- Manage courses: `/index.php?table=tblcourse`

---

## Future Enhancements (Suggestions)

1. **Improved Signup Flow**:
   - Collect program and year level during signup
   - Validate student number format
   - Add email verification

2. **Enrollment Features**:
   - Prerequisite checking
   - Schedule conflict detection
   - Waitlist for full courses
   - Enrollment periods/deadlines

3. **Student Features**:
   - View grades
   - Print enrollment form
   - View class schedule
   - Track academic progress

---

Last Updated: December 18, 2025
