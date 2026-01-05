# Role Permissions Guide

## 🔐 Enrollment Management System - User Roles & Permissions

### **System Administrator (Super Admin)** 👑
**Login:** `admin` / `admin123`

#### **Full System Access**
- ✅ **Complete Control** - Can access and modify everything in the system
- ✅ **All Tables** - Access to every database table
- ✅ **All Actions** - Create, Read, Update, Delete, Export, Restore

#### **What Super Admin Can Do:**

**📊 Dashboard & Navigation**
- ✅ View system-wide dashboard with all statistics
- ✅ Access all sidebar menu items
- ✅ See all data tables and management options

**👥 User Management**
- ✅ **Manage Users** - Create, edit, delete user accounts
- ✅ **Manage Roles** - Create and modify role permissions
- ✅ **Reset Passwords** - Reset any user's password
- ✅ **Account Control** - Activate/deactivate user accounts

**🎓 Academic Management**
- ✅ **Students** - Full CRUD operations on student records
- ✅ **Faculty** - Manage instructor information and assignments
- ✅ **Courses** - Create, modify, and delete courses
- ✅ **Programs** - Manage academic programs and curricula
- ✅ **Departments** - Organize and manage departments

**📚 Enrollment Management**
- ✅ **Enrollments** - Complete control over student enrollments
- ✅ **Sections** - Create and manage class sections
- ✅ **Schedules** - Set up class schedules and room assignments
- ✅ **Prerequisites** - Manage course prerequisites

**🏢 Infrastructure Management**
- ✅ **Rooms** - Manage classroom and facility information
- ✅ **Terms** - Create and manage academic terms/semesters
- ✅ **System Settings** - Configure system-wide settings

**📈 Reports & Analytics**
- ✅ **All Reports** - Generate any type of report
- ✅ **Data Export** - Export all data in CSV/PDF formats
- ✅ **System Analytics** - View system usage and statistics

---

### **Faculty Member** 👨‍🏫
**Login:** `faculty` / `faculty123`

#### **Academic Management Access**
- ✅ **Teaching-Related** - Access to academic and student information
- ✅ **Limited Tables** - Access to relevant academic tables only
- ✅ **Read/Write** - Can view and modify academic data (no user management)

#### **What Faculty Can Do:**

**📊 Dashboard & Navigation**
- ✅ View academic dashboard with class and student statistics
- ✅ Access academic-related sidebar menu items
- ❌ Cannot see user management or system administration options

**🎓 Student Management**
- ✅ **View Students** - See all student information and profiles
- ✅ **Edit Students** - Modify student academic information
- ✅ **Student Records** - Access academic records and history
- ❌ Cannot delete students or manage user accounts

**📚 Course & Section Management**
- ✅ **View Courses** - See all course information and details
- ✅ **View Sections** - Access class sections and schedules
- ✅ **Class Lists** - Generate class rosters and attendance lists
- ✅ **Course Materials** - Access course descriptions and requirements

**📝 Enrollment Management**
- ✅ **View Enrollments** - See student enrollment records
- ✅ **Manage Grades** - Enter and modify student grades
- ✅ **Enrollment Status** - Update enrollment statuses
- ✅ **Academic Progress** - Track student academic progress

**🏢 Academic Information**
- ✅ **Programs** - View academic program information
- ✅ **Departments** - Access department information
- ✅ **Prerequisites** - View course prerequisite information
- ✅ **Terms** - View academic term information

**📈 Academic Reports**
- ✅ **Class Reports** - Generate class-specific reports
- ✅ **Student Reports** - Create student academic reports
- ✅ **Grade Reports** - Export grade sheets and transcripts
- ✅ **Enrollment Reports** - View enrollment statistics

**❌ What Faculty Cannot Do:**
- ❌ **User Management** - Cannot create, edit, or delete user accounts
- ❌ **Role Management** - Cannot modify permissions or roles
- ❌ **System Settings** - Cannot change system configurations
- ❌ **Delete Records** - Cannot permanently delete academic records
- ❌ **Room Management** - Cannot modify room or facility information

---

### **Student** 🎓
**Login:** `student` / `student123`

#### **Limited Read-Only Access**
- ✅ **View-Only** - Can view relevant academic information
- ✅ **Personal Data** - Can manage own profile information
- ✅ **Academic Info** - Access to course and program information

#### **What Students Can Do:**

**📊 Dashboard & Navigation**
- ✅ View personal dashboard with own academic information
- ✅ Limited sidebar access to relevant information only
- ❌ Cannot see administrative or management options

**👤 Personal Profile**
- ✅ **View Profile** - See own personal information
- ✅ **Edit Profile** - Update personal details (name, email, password)
- ✅ **Academic Status** - View own academic standing and progress
- ❌ Cannot modify academic records or enrollment status

**📚 Academic Information (View Only)**
- ✅ **View Courses** - Browse available courses and descriptions
- ✅ **View Programs** - See academic program information
- ✅ **View Departments** - Access department information
- ✅ **Course Catalog** - Browse course offerings and requirements

**📝 Personal Academic Records**
- ✅ **Own Enrollments** - View personal enrollment history
- ✅ **Own Grades** - See personal grades and transcripts
- ✅ **Class Schedule** - View personal class schedule
- ✅ **Academic History** - Access personal academic records

**📈 Personal Reports**
- ✅ **Transcript** - Generate personal transcript
- ✅ **Schedule** - Export personal class schedule
- ✅ **Enrollment History** - View enrollment records
- ❌ Cannot access other students' information

**❌ What Students Cannot Do:**
- ❌ **Modify Data** - Cannot edit any academic records
- ❌ **Other Students** - Cannot view other students' information
- ❌ **Administrative Functions** - No access to management features
- ❌ **System Settings** - Cannot change any system configurations
- ❌ **User Management** - Cannot create or modify user accounts
- ❌ **Enrollment Changes** - Cannot modify enrollment status
- ❌ **Grade Entry** - Cannot enter or modify grades

---

## 🔒 Security Features

### **Authentication**
- ✅ **Secure Login** - Password hashing with PHP's password_hash()
- ✅ **Session Management** - Secure session handling with cleanup
- ✅ **Account Lockout** - Automatic lockout after 5 failed attempts
- ✅ **CSRF Protection** - All forms protected against CSRF attacks

### **Authorization**
- ✅ **Role-Based Access** - Permissions based on user roles
- ✅ **Table-Level Security** - Access control at database table level
- ✅ **Action-Level Security** - Specific permissions for each action
- ✅ **UI Security** - Interface elements hidden based on permissions

### **Data Protection**
- ✅ **SQL Injection Prevention** - All queries use prepared statements
- ✅ **Input Validation** - Server-side validation on all inputs
- ✅ **Output Escaping** - All output properly escaped
- ✅ **Audit Trail** - Login attempts and actions logged

---

## 📋 Permission Matrix

| Feature | Super Admin | Faculty | Student |
|---------|-------------|---------|---------|
| **User Management** | ✅ Full | ❌ None | ❌ None |
| **Student Records** | ✅ Full | ✅ View/Edit | ❌ Own Only |
| **Course Management** | ✅ Full | ✅ View | ✅ View |
| **Enrollment Management** | ✅ Full | ✅ Grades Only | ❌ View Own |
| **Reports & Export** | ✅ All | ✅ Academic | ✅ Personal |
| **System Settings** | ✅ Full | ❌ None | ❌ None |
| **Profile Management** | ✅ All Users | ✅ Own | ✅ Own |

---

## 🚀 Getting Started

### **For Super Administrators:**
1. Login with `admin` / `admin123`
2. Start by reviewing user accounts and roles
3. Configure system settings and academic terms
4. Set up departments, programs, and courses
5. Create faculty and student accounts

### **For Faculty Members:**
1. Login with `faculty` / `faculty123`
2. Review your assigned courses and sections
3. Access student rosters and information
4. Enter grades and manage enrollments
5. Generate academic reports as needed

### **For Students:**
1. Login with `student` / `student123`
2. Update your profile information
3. View your class schedule and enrollments
4. Check your grades and academic progress
5. Browse available courses and programs

---

## 📞 Support

If you need additional permissions or have questions about system access:
- **Super Administrators** can modify user roles and permissions
- **System issues** should be reported to the IT department
- **Academic questions** should be directed to faculty or academic advisors