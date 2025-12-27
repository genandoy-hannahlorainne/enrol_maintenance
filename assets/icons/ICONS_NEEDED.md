# Icons Needed for the Application

This document lists all the icons needed for the enrollment system. Place SVG or PNG icon files in this directory with the exact names listed below.

## Icon Files Required

### Authentication & User (✅ Available)
- `graduation-cap.png` - Logo icon for login page ✅
- `user.png` - Username input field icon ✅
- `lock.png` - Password input field icon ✅
- `sign-in.png` - Sign in button icon ✅
- `login.png` - Alternative login icon ✅
- `logout.png` - Logout button icon ✅
- `exclamation.png` - Error/warning icon ✅

### Navigation & Actions (✅ Available)
- `student.png` - Students menu icon ✅
- `course.png` - Courses menu icon ✅
- `section.png` - Sections menu icon ✅
- `enrollment.png` - Enrollments menu icon ✅
- `instructor.png` - Instructors menu icon ✅
- `department.png` - Departments menu icon ✅
- `program.png` - Programs menu icon ✅
- `room.png` - Rooms menu icon ✅
- `term.png` - Terms menu icon ✅
- `prereq.png` - Course prerequisites icon ✅
- `role.png` - User roles icon ✅
- `student-dashboard.png` - Student dashboard icon ✅

### CRUD Actions (✅ Available)
- `add.png` - Add/Create new item ✅
- `edit.png` - Edit item ✅
- `trash.png` - Delete item ✅
- `eye.png` - View details ✅
- `save.png` - Save changes ✅
- `times.png` - Close/Cancel ✅

### Status & Alerts (✅ Available)
- `check-circle.svg` - Success message ✅ (SVG)
- `exclamation.png` - Error/Warning message ✅
- `exclamation-circle.png` - Warning message ✅
- `info-cicle.png` - Info message ✅
- `spinner.png` - Loading spinner ✅

### Navigation (✅ Available)
- `chevron-left.png` - Previous/Back ✅
- `chevron-right.png` - Next/Forward ✅
- `dashboard.png` - Dashboard icon ✅

### Misc (✅ Available)
- `search.png` - Search icon ✅

## Icon Specifications

- **Format**: PNG (preferred) or SVG
- **Size**: 24x24px (base size), 48x48px for high-DPI displays
- **Color**: Icons should work well with the Bento UI color scheme
- **Style**: Line icons or solid icons (keep consistent)
- **Background**: Transparent background for PNG files

## Recommended Icon Sources

1. **Heroicons** - https://heroicons.com/ (Free, MIT License)
2. **Feather Icons** - https://feathericons.com/ (Free, MIT License)
3. **Lucide** - https://lucide.dev/ (Free, ISC License)
4. **Bootstrap Icons** - https://icons.getbootstrap.com/ (Free, MIT License)
5. **Iconoir** - https://iconoir.com/ (Free, MIT License)

## Usage in Code

Icons will be used like this:
```php
<?php echo icon('user', 'icon'); ?>
<?php echo iconSvg('user', 'icon lg'); ?>
```

The system automatically checks for PNG files first, then SVG files as fallback.
