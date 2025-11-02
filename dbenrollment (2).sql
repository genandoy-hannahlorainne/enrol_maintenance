-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 28, 2025 at 06:06 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `dbenrollment`
--

-- --------------------------------------------------------

--
-- Table structure for table `tblcourse`
--

CREATE TABLE `tblcourse` (
  `course_id` int(11) NOT NULL,
  `course_code` varchar(20) NOT NULL,
  `course_title` varchar(100) NOT NULL,
  `units` int(11) NOT NULL,
  `lecture_hours` int(11) NOT NULL,
  `lab_hours` int(11) NOT NULL,
  `dept_id` int(11) NOT NULL,
  `is_deleted` tinyint(1) DEFAULT 0,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tblcourse`
--

INSERT INTO `tblcourse` (`course_id`, `course_code`, `course_title`, `units`, `lecture_hours`, `lab_hours`, `dept_id`, `is_deleted`, `deleted_at`) VALUES
(1, 'ITEC 301', 'Advance Programming', 3, 2, 3, 1, 0, NULL),
(2, 'INTE 351', 'Systems Analysis and Design', 3, 3, 0, 1, 0, NULL),
(3, 'COMP 027', 'Mobile Application Development (SMP PLUS)', 3, 2, 3, 1, 0, NULL),
(4, 'COMP 025', 'Project Management', 3, 2, 3, 1, 0, NULL),
(5, 'COMP 019', 'Applications Development and Emerging Technologies', 3, 2, 3, 1, 0, NULL),
(6, 'COMP 018', 'Database Administration', 3, 2, 3, 1, 0, NULL),
(8, 'COMP 017', 'Multimedia', 3, 2, 3, 1, 0, NULL),
(9, 'COMP 015', 'Fundamentals of Research', 3, 3, 0, 1, 0, NULL),
(10, 'COMP 016', 'Web Development', 3, 2, 3, 1, 0, NULL),
(11, 'ITEC 201', 'Practicum 1 (Junior Programmer 1 / Junior Programmer 2 - 300 hours)', 3, 3, 3, 1, 0, NULL),
(12, 'COMP 009', 'Object Oriented Programming', 3, 2, 3, 1, 0, NULL),
(13, 'COMP 010', 'Information Management', 3, 2, 3, 1, 0, NULL),
(14, 'COMP 012', 'Network Administration', 3, 3, 0, 1, 0, NULL),
(15, 'COMP 013', 'Human Computer Interaction', 3, 3, 0, 1, 0, NULL),
(16, 'COMP 014', 'Quantitative Methods with Modeling and Simulation', 3, 2, 3, 1, 0, NULL),
(17, 'COMP 030', 'Business Intelligence', 3, 2, 3, 1, 0, NULL),
(18, 'INTE 403', 'Systems Administration and Maintenance', 3, 2, 3, 1, 0, NULL),
(19, 'PATHFIT 4', 'Physical Activity Towards Health and Fitness 4', 2, 2, 0, 1, 0, NULL),
(20, 'COMP 006', 'Data Structures and Algorithms', 3, 2, 3, 1, 0, NULL),
(21, 'COMP 007', 'Operating Systems', 3, 2, 3, 1, 0, NULL),
(22, 'COMP 008', 'Data Communications and Networking', 3, 2, 3, 1, 0, NULL),
(23, 'COMP 023', 'Social and Professional Issues in Computing', 3, 3, 0, 1, 0, NULL),
(24, 'INTE 201', 'Programming 3 (Structured Programming)', 3, 2, 3, 1, 0, NULL),
(25, 'INTE 202', 'Integrative Programming and Technologies 1', 3, 2, 3, 1, 0, NULL),
(26, 'PATHFIT 3', 'Physical Activity Towards Health and Fitness 3', 2, 2, 0, 1, 0, NULL),
(27, 'COMP 003', 'Computer Programming 2', 3, 2, 3, 1, 0, NULL),
(28, 'COMP 004', 'Discrete Structures 1', 3, 3, 0, 1, 0, NULL),
(29, 'COMP 024', 'Technopreneurship', 3, 3, 0, 1, 0, NULL),
(30, 'CWTS 002', 'Civic Welfare Training Service 2', 3, 3, 0, 1, 0, NULL),
(31, 'GEED 001', 'Understanding the Self/Pag-unawa sa Sarili', 3, 3, 0, 1, 0, NULL),
(32, 'GEED 007', 'Science, Technology and Society/Agham, Teknolohiya, at Lipunan', 3, 3, 0, 1, 0, NULL),
(33, 'ITEC 103', 'Hardware/Software Installation and Maintenance', 3, 2, 3, 1, 0, NULL),
(34, 'ITEC 104', 'Basic Electronics', 3, 2, 3, 1, 0, NULL),
(35, 'PATHFIT 2', 'Physical Activity Towards Health and Fitness 2', 2, 2, 0, 1, 0, NULL),
(36, 'COMP 001', 'Introduction to Computing', 3, 2, 3, 1, 0, NULL),
(37, 'COMP 002', 'Computer Programming 1', 3, 2, 3, 1, 0, NULL),
(38, 'CWTS 001', 'Civic Welfare Training Service 1', 3, 3, 0, 1, 0, NULL),
(39, 'GEED 004', 'Mathematics in the Modern World/Matematika sa Makabagong Daigdig', 3, 3, 0, 1, 0, NULL),
(40, 'GEED 005', 'Purposive Communication/Malayuning Komunikasyon', 3, 3, 0, 1, 0, NULL),
(41, 'ITEC 101', 'Keyboarding and Documents Processing with Laboratory', 3, 2, 3, 1, 0, NULL),
(42, 'ITEC 102', 'Basic Computer Hardware Servicing', 3, 2, 3, 1, 0, NULL),
(43, 'PATHFIT 1', 'Physical Activity Towards Health and Fitness 1', 2, 2, 0, 1, 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tblcourse_prerequisite`
--

CREATE TABLE `tblcourse_prerequisite` (
  `course_id` int(11) NOT NULL,
  `prereq_course_id` int(11) NOT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tblcourse_prerequisite`
--

INSERT INTO `tblcourse_prerequisite` (`course_id`, `prereq_course_id`, `deleted_at`) VALUES
(1, 27, NULL),
(2, 15, NULL),
(3, 2, NULL),
(5, 10, NULL),
(8, 10, NULL),
(10, 25, NULL),
(12, 22, NULL),
(14, 22, NULL),
(19, 26, NULL),
(21, 36, NULL),
(24, 27, NULL),
(26, 35, NULL),
(28, 39, NULL),
(33, 42, NULL),
(35, 43, NULL),
(37, 36, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tbldepartment`
--

CREATE TABLE `tbldepartment` (
  `dept_id` int(11) NOT NULL,
  `dept_code` varchar(10) NOT NULL,
  `dept_name` varchar(100) NOT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbldepartment`
--

INSERT INTO `tbldepartment` (`dept_id`, `dept_code`, `dept_name`, `deleted_at`) VALUES
(1, 'CCIS', 'College of Computer and Information Sciences', NULL),
(2, 'COE', 'College of Education', NULL),
(3, 'CE', 'College of Engineering', NULL),
(4, 'CSSD', 'College of Social Sciences Development', NULL),
(5, 'COMT', 'College of Office Management and Technology', NULL),
(6, 'CBA', 'College of Business Administration', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tblenrollment`
--

CREATE TABLE `tblenrollment` (
  `enrollment_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `section_id` int(11) NOT NULL,
  `date_enrolled` date NOT NULL,
  `status` enum('Withdraw','Enrolled','Drop','Unenrolled','Failed') DEFAULT 'Enrolled',
  `letter_grade` varchar(5) DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tblenrollment`
--

INSERT INTO `tblenrollment` (`enrollment_id`, `student_id`, `section_id`, `date_enrolled`, `status`, `letter_grade`, `deleted_at`) VALUES
(23, 14, 1, '2005-09-15', 'Enrolled', 'A', '2025-10-28 13:03:42');

-- --------------------------------------------------------

--
-- Table structure for table `tblinstructor`
--

CREATE TABLE `tblinstructor` (
  `instructor_id` int(11) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `dept_id` int(11) NOT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tblinstructor`
--

INSERT INTO `tblinstructor` (`instructor_id`, `last_name`, `first_name`, `email`, `dept_id`, `deleted_at`) VALUES
(1, 'Santos', 'John Dustin', 'jddsantos@pup.edu.ph', 1, NULL),
(2, 'Santos', 'Aren Dred', 'arendred.santos@pup.edu.ph', 1, NULL),
(3, 'Minalabag', 'Christian Jim', 'jim.minalabag@pup.edu.ph', 3, NULL),
(4, 'Modesto', 'Lady Melinda', 'ladymelindaminette.modesto@pup.edu.ph', 1, NULL),
(5, 'Villarosa', 'Steven', 'ssvillarosa@gmail.com', 1, NULL),
(6, 'Almirañez', 'Gecilie', 'almiranez.gecilie@gmail.com', 1, NULL),
(7, 'San Luis', 'Angelo Joshua', 'sanluis.aj@pup.edu.ph', 1, NULL),
(8, 'Franco', 'Francis', 'prof.francis.franco@gmail.com', 1, NULL),
(9, 'Lingo', 'Orlando', 'lingo.orlando@pup.edu.ph', 1, NULL),
(10, 'Tengco', 'Ronald Joy', 'tengco.ronaldjoy@pup.edu.ph', 1, NULL),
(11, 'Canlas', 'Bernadette', 'canlas.bernadetter@gmail.com', 2, NULL),
(12, 'Angeles', 'Nelson', 'angeles.nelson@pup.edu.ph', 1, NULL),
(13, 'Villacorta', 'Karl Christian', 'villacorta.karlchristian@pup.edu.ph', 2, NULL),
(14, 'Garcia', 'Mhel', 'garcia.mhel@pup.edu.ph', 5, NULL),
(15, 'Bayot', 'Vicente', 'bayot.vicente@pup.edu.ph', 2, NULL),
(16, 'Lim', 'Evangeline', 'lim.evangeline@pup.edu.ph', 2, NULL),
(17, 'Ortega', 'Israel', 'ortega.israel@pup.edu.ph', 2, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tblprogram`
--

CREATE TABLE `tblprogram` (
  `program_id` int(11) NOT NULL,
  `program_code` varchar(20) NOT NULL,
  `program_name` varchar(100) NOT NULL,
  `dept_id` int(11) NOT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tblprogram`
--

INSERT INTO `tblprogram` (`program_id`, `program_code`, `program_name`, `dept_id`, `deleted_at`) VALUES
(1, 'BSECE', 'Bachelor of Science in Electronics Engineering ', 3, NULL),
(2, 'BSIT', 'Bachelor of Science in Information Technology', 1, NULL),
(3, 'BSED-MATH', 'Bachelor in Secondary Education Major in Mathematics', 2, NULL),
(4, 'BSME', 'Bachelor of Science in Mechanical Engineering', 3, NULL),
(5, 'DIT', 'Diploma in Information Technology', 1, NULL),
(6, 'BSED-ENGLISH', 'Bachelor in Secondary Education Major in English', 2, NULL),
(7, 'BSPSY', 'Bachelor of Science in Psychology', 4, NULL),
(8, 'BSBA', 'Bachelor of Science in Business Administration', 6, NULL),
(9, 'BSBA-HRM', 'Bachelor of Science in Business Administration Major in Human Resource Management', 6, NULL),
(10, 'BSOA', 'Bachelor of Science in Office Administration', 5, NULL),
(11, 'DOMT', 'Diploma in Office Management Technology', 5, NULL),
(12, 'BSBA-MM', 'Bachelor of Science in Business Administration major in Marketing Management', 6, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tblroom`
--

CREATE TABLE `tblroom` (
  `room_id` int(11) NOT NULL,
  `building` varchar(50) NOT NULL,
  `room_code` varchar(20) NOT NULL,
  `capacity` int(11) NOT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tblroom`
--

INSERT INTO `tblroom` (`room_id`, `building`, `room_code`, `capacity`, `deleted_at`) VALUES
(1, 'Building A', 'DOST Laboratory', 60, NULL),
(2, 'Building A', 'A-204', 60, NULL),
(3, 'Building A', 'A-203', 60, NULL),
(4, 'Building A', 'A-202', 60, NULL),
(5, 'Building A', 'Aboitiz Laboratory', 40, NULL),
(6, 'Building A', 'A-301', 60, NULL),
(7, 'Building A', 'A-302', 60, NULL),
(8, 'Building A', 'A-303', 60, NULL),
(9, 'Building A', 'A-304', 60, NULL),
(10, 'Building A', 'A-305', 60, NULL),
(11, 'Building A', 'Bayers Lab', 40, NULL),
(12, 'Building A', 'A-401', 60, NULL),
(13, 'Building A', 'A-402', 60, NULL),
(14, 'Building A', 'A-403', 60, NULL),
(15, 'Building A', 'A-404', 60, NULL),
(16, 'Building A', 'A-405', 60, NULL),
(18, 'Building B', 'B-101', 40, NULL),
(19, 'Engr Bldg', 'E-102', 40, NULL),
(20, 'Engr Bldg', 'E-201', 40, NULL),
(21, 'Engr Bldg', 'E-202', 40, NULL),
(22, 'Engr Bldg', 'E-203', 40, NULL),
(23, 'Engr Bldg', 'E-301', 40, NULL),
(24, 'Engr Bldg', 'E-302', 40, NULL),
(25, 'Engr Bldg', 'E-303', 40, NULL),
(26, 'Engr Bldg', 'AVR', 50, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tblsection`
--

CREATE TABLE `tblsection` (
  `section_id` int(11) NOT NULL,
  `section_code` varchar(20) NOT NULL,
  `course_id` int(11) NOT NULL,
  `term_id` int(11) NOT NULL,
  `instructor_id` int(11) NOT NULL,
  `day_pattern` varchar(20) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `room_id` int(11) NOT NULL,
  `max_capacity` int(11) NOT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tblsection`
--

INSERT INTO `tblsection` (`section_id`, `section_code`, `course_id`, `term_id`, `instructor_id`, `day_pattern`, `start_time`, `end_time`, `room_id`, `max_capacity`, `deleted_at`) VALUES
(1, 'DIT3-1', 1, 1, 7, 'S', '08:00:00', '12:30:00', 1, 32, NULL),
(2, 'DIT3-1', 2, 1, 1, 'S', '18:30:00', '21:00:00', 5, 32, NULL),
(3, 'DIT3-1', 3, 1, 2, 'Th', '16:00:00', '21:00:00', 5, 32, NULL),
(4, 'DIT3-1', 4, 1, 3, 'F', '10:00:00', '14:00:00', 5, 32, NULL),
(11, 'DIT3-1', 5, 1, 5, 'S', '13:00:00', '18:00:00', 11, 24, NULL),
(12, 'DIT3-1', 6, 1, 6, 'T', '10:30:00', '15:30:00', 5, 32, NULL),
(13, 'DIT3-1', 8, 1, 4, 'T', '17:00:00', '20:00:00', 5, 32, NULL),
(14, 'DIT3-1', 9, 1, 4, 'T', '17:00:00', '20:00:00', 5, 32, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tblstudent`
--

CREATE TABLE `tblstudent` (
  `student_id` int(11) NOT NULL,
  `student_no` varchar(20) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `middle_initial` varchar(5) DEFAULT NULL COMMENT 'Student middle initial',
  `email` varchar(100) NOT NULL,
  `gender` enum('Male','Female') NOT NULL,
  `birthdate` date NOT NULL,
  `year_level` int(11) NOT NULL,
  `program_id` int(11) NOT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tblstudent`
--

INSERT INTO `tblstudent` (`student_id`, `student_no`, `last_name`, `first_name`, `middle_initial`, `email`, `gender`, `birthdate`, `year_level`, `program_id`, `deleted_at`) VALUES
(1, '2023-00424-TG-0', 'Alejandro', 'Aleck Mcklaiyre', 'S', 'aleck.alejandro04@gmail.com', 'Female', '2004-09-03', 3, 5, NULL),
(2, '2023-00425-TG-0', 'Andaya', 'Gener Jr.', 'B', 'generandaya4@gmail.com', 'Male', '2004-09-17', 3, 5, NULL),
(3, '2023-00426-TG-0', 'Arroyo', 'John Matthew', 'C', 'johnmatthewarroyo2@gmail.com', 'Male', '2005-01-01', 3, 5, NULL),
(4, '2023-00427-TG-0', 'Barcelos', 'Kevin Joseph', 'H', 'barceloskevinjoseph@gmail.com', 'Male', '2005-02-18', 3, 5, NULL),
(5, '2023-00429-TG-0', 'Citron', 'Kathleen', 'F', 'citron.kathleen@gmail.com', 'Female', '2005-09-20', 3, 5, NULL),
(6, '2023-00431-TG-0', 'Consultado', 'Kirby', 'D', 'kirbyconsultado@gmail.com', 'Male', '2005-09-10', 3, 5, NULL),
(7, '2023-00432-TG-0', 'De Leon', 'Jasmine Robelle', 'B', 'yaskyeria@gmail.com', 'Female', '2004-08-04', 3, 5, NULL),
(8, '2023-00433-TG-0', 'Delima', 'Justine', 'W', 'delimajustine24@gmail.com', 'Male', '2005-02-24', 3, 5, NULL),
(9, '2023-00496-TG-0', 'Delumen', 'Ivan', 'E', 'ivandelumen05@gmail.com', 'Male', '2004-10-28', 3, 5, NULL),
(10, '2023-00434-TG-0', 'Durante', 'Stephanie', 'F', 'durantestephanie07@gmail.com', 'Female', '2005-02-22', 3, 5, NULL),
(11, '2023-00435-TG-0', 'Esparagoza', 'Mikka Kette', 'O', 'esparagozamikkakette@gmail.com', 'Female', '2004-11-12', 3, 5, NULL),
(12, '2023-00436-TG-0', 'Florido', 'Maydelyn', 'E', 'maydelynflorido07@gmail.com', 'Female', '2005-06-07', 3, 5, NULL),
(13, '2023-00437-TG-0', 'Francisco', 'Krislyn Janelle', 'E', 'krislynfrancisco0815@gmail.com', 'Female', '2005-08-20', 3, 5, NULL),
(14, '2023-00438-TG-0', 'Genandoy', 'Hannah Lorainne', 'K', 'hann000345@gmail.com', 'Female', '2005-04-03', 3, 5, NULL),
(15, '2023-00439-TG-0', 'Gomez', 'Ashley Hermione', 'L', 'hermionegomez49@gmail.com', 'Female', '2005-07-10', 3, 5, NULL),
(16, '2023-00498-TG-0', 'Lazaro', 'Franco Alfonso', 'A', 'francoalfonso411@gmail.com', 'Male', '2005-04-11', 3, 5, NULL),
(17, '2023-00440-TG-0', 'Mamasalanang', 'Gerald', 'R', 'cscb.vpr.gerald@gmail.com', 'Male', '2005-10-26', 3, 5, NULL),
(18, '2023-00441-TG-0', 'Mejares', 'James Michael', 'L', 'jamesmichaelmejares@gmail.com', 'Male', '2005-11-07', 3, 5, NULL),
(19, '2023-00443-TG-0', 'Mosquito', 'Michael Angelo', 'C', 'michaelmosquito147@gmail.com', 'Male', '2005-06-08', 3, 5, NULL),
(20, '2023-00519-TG-0', 'Nolluda', 'John Carlo', 'G', 'johncarlonolluda@gmail.com', 'Male', '2004-09-18', 3, 5, NULL),
(21, '2023-00444-TG-0', 'Piadozo', 'Edriane', 'Y', 'piadozoedriane@gmail.com', 'Male', '2005-01-01', 3, 5, NULL),
(22, '2023-00445-TG-0', 'Quiambao', 'Ma. Patricia Anne', 'W', 'patriciaquiambao078@gmail.com', 'Female', '2004-07-13', 3, 5, NULL),
(23, '2023-00446-TG-0', 'Relente', 'Patricia Joy', 'P', 'relente.patriciajoy@gmail.com', 'Female', '2004-01-03', 3, 5, NULL),
(24, '2023-00447-TG-0', 'Reyes', 'Simone Jake', 'J', 'reyesjake262@gmail.com', 'Male', '2004-11-17', 3, 5, NULL),
(25, '2023-00448-TG-0', 'Riomalos', 'Zyrrah Feil', 'A', 'zriomalos@gmail.com', 'Female', '2005-09-24', 3, 5, NULL),
(26, '2023-00449-TG-0', 'Siervo', 'Jallaine Perpetua', 'Y', 'jallainesiervo143@gmail.com', 'Female', '2004-08-23', 3, 5, NULL),
(27, '2023-00450-TG-0', 'Uy', 'Angelica Joy', 'R', 'angelicajoyuy16@gmail.com', 'Female', '2004-12-16', 3, 5, NULL),
(28, '2023-00451-TG-0', 'Vesliño', 'Marc', 'O', 'marcveslino000@gmail.com', 'Male', '2005-05-04', 3, 5, NULL),
(29, '2023-00495-TG-0', 'Victorioso', 'Daniel', 'S', 'danielvictorioso03@gmail.com', 'Male', '2000-11-05', 3, 5, NULL),
(30, '2023-00452-TG-0', 'Villas', 'Clarence', 'W', 'villasclarence56@gmail.com', 'Female', '2004-10-04', 3, 5, NULL),
(31, '2023-00453-TG-0', 'Ynion', 'Ma. Bea Mae', 'G', 'mabeamaeynion@gmail.com', 'Female', '2004-07-29', 3, 5, NULL),
(32, '2024-00309-TG-0', 'Acido', 'Roland Renz', 'Q', 'acidorenz22@gmail.com', 'Male', '2004-09-22', 2, 5, NULL),
(33, '2024-00310-TG-0', 'Allego', 'Yuan Paolo', 'J', 'allegoyuanpaolo@gmail.com', 'Male', '2005-12-30', 2, 5, NULL),
(34, '2024-00515-TG-0', 'Andador', 'Kim Phillip', 'Z', 'andadorkimphillipg@gmail.com', 'Male', '2005-11-16', 2, 5, NULL),
(35, '2024-00524-TG-0', 'Arellano', 'Charlz Kenneth', 'T', 'tkminer000@gmail.com', 'Male', '2003-12-09', 2, 5, NULL),
(36, '2024-00311-TG-0', 'Ariba', 'Mariane Andrea', 'U', 'marianeariba12@gmail.com', 'Female', '2005-12-10', 2, 5, NULL),
(37, '2024-00480-TG-0', 'Bangaysiso', 'Denze Gervin', 'U', 'denzegervin@gmail.com', 'Male', '2005-06-12', 2, 5, NULL),
(38, '2024-00312-TG-0', 'Baquiran', 'Prinz Walter', 'M', 'baquiranprinzwalter@gmail.com', 'Male', '2006-10-09', 2, 5, NULL),
(39, '2024-00313-TG-0', 'Bawlite', 'Aivan Gabriel', 'E', 'bawliteaivan@gmail.com', 'Male', '2006-08-08', 2, 5, NULL),
(40, '2024-00314-TG-0', 'Bigtas', 'Jose Manuel', 'H', 'jmbigtasp0325@gmail.com', 'Male', '2006-03-25', 2, 5, NULL),
(41, '2024-00315-TG-0', 'Cabasug', 'Francis Dale', 'Y', 'franciscabasug26@gmail.com', 'Male', '0006-12-25', 2, 5, NULL),
(42, '2024-00368-TG-0', 'Cabiades', 'Stephen Cedric', 'Y', 'sccabiades@gmail.com', 'Male', '2006-02-09', 2, 5, NULL),
(43, '2024-00317-TG-0', 'Castillo', 'John Paul', 'U', 'castillojohnpaul001@gmail.com', 'Male', '2005-02-19', 2, 5, NULL),
(44, '2024-00320-TG-0', 'Castro', 'John Vincent', 'F', 'castrojohn105@gmail.com', 'Male', '2006-05-17', 2, 5, NULL),
(45, '2024-00398-TG-0', 'Catalan', 'James Rolmer', 'Q', 'jamescatalan19@gmail.com', 'Male', '2006-03-19', 2, 5, NULL),
(46, '2024-00479-TG-0', 'Crisanto', 'Lyra', 'M', 'crisantolyra@gmail.com', 'Male', '2006-05-24', 2, 5, NULL),
(47, '2024-00324-TG-0', 'Cruz', 'Arvin James', 'M', 'arvinjamescruz23@gmail.com', 'Male', '2006-08-23', 2, 5, NULL),
(48, '2024-00325-TG-0', 'Dulaca', 'Amando III', 'B', 'amandodulacaiii0@gmail.com', 'Male', '2006-07-20', 2, 5, NULL),
(49, '2024-00327-TG-0', 'Espedido', 'Narciso Miguel', 'U', 'migz9.narciso@gmail.com', 'Male', '2004-10-04', 2, 5, NULL),
(50, '2024-00328-TG-0', 'Floresca', 'Duvan', 'V', 'duvanfloresca@gmail.com', 'Male', '2004-05-15', 2, 5, NULL),
(51, '2024-00329-TG-0', 'Furaque', 'Patricia Hannah', 'S', 'furaquepatriciahannah@gmail.com', 'Female', '2004-12-08', 2, 5, NULL),
(52, '2024-00330-TG-0', 'Libay', 'Jed', 'E', 'libayjeddelarema@gmail.comv', 'Male', '2006-02-07', 2, 5, NULL),
(53, '2024-00332-TG-0', 'Limbaña', 'Renz Johanan', 'Q', 'renzlimbana@gmail.com', 'Male', '2005-02-26', 2, 5, NULL),
(54, '2024-00333-TG-0', 'Lipata', 'Hanz Gemuel', 'R', 'lipatagemuelhanzy@gmail.com', 'Male', '2006-05-09', 2, 5, NULL),
(55, '2024-00334-TG-0', 'Lopez', 'Xander Ney', 'L', 'lopez.xander.ney016@gmail.com', 'Male', '2005-05-12', 2, 5, NULL),
(56, '2024-00337-TG-0', 'Mabalo', 'Jeremiah', 'E', 'mabalojeremiah@gmail.com', 'Male', '2006-08-07', 2, 5, NULL),
(57, '2024-00340-TG-0', 'Mandapat', 'Lloyd Frederick ', 'N', 'lloyd.mandapat36@gmail.com', 'Male', '2006-03-06', 2, 5, NULL),
(58, '2024-00341-TG-0', 'Mariano', 'Iya Leonora', 'C', 'iyaonairam@gmail.com', 'Female', '2006-12-16', 2, 5, NULL),
(59, '2024-00343-TG-0', 'Mejilla', 'Hezekiah', 'X', 'hrmejilla@gmail.com', 'Male', '2005-12-30', 2, 5, NULL),
(60, '2024-00346-TG-0', 'Meneses', 'Daniel', 'I', 'danielmeneses434@gmail.com', 'Male', '2006-02-06', 2, 5, NULL),
(61, '2024-00351-TG-0', 'Nale', 'Luther Ian', 'W', 'lutheriannale@gmail.com', 'Male', '2005-03-19', 2, 5, NULL),
(62, '2024-00353-TG-0', 'Navarro', 'Leanne Jean', 'I', 'leannejn4@gmail.com', 'Female', '2006-07-04', 2, 5, NULL),
(63, '2024-00369-TG-0', 'Pascua', 'Vlee Joel', 'B', 'vleepascua04@gmail.com', 'Male', '2006-04-04', 2, 5, NULL),
(64, '2024-00356-TG-0', 'Ramos', 'John Renz', 'J', 'johnrenzr03@gmail.com', 'Male', '2003-08-23', 2, 5, NULL),
(65, '2024-00357-TG-0', 'Reniva', 'Rolando Miguel', 'O', 'miggireniva123@gmail.com', 'Male', '2005-12-16', 2, 5, NULL),
(66, '2024-00358-TG-0', 'Salosagcol', 'Marco Miguel', 'T', 'smarcomiguel222@gmail.com', 'Male', '2005-08-28', 2, 5, NULL),
(67, '2024-00359-TG-0', 'Salvador', 'Mary Elizabeth', 'D', 'maryelizabeth09584@gmail.com', 'Female', '0000-00-00', 2, 5, NULL),
(68, '2024-00360-TG-0', 'Samuya', 'Avelino Joseph', 'K', 'avelinosamuya1@gmail.com', 'Male', '2005-04-24', 2, 5, NULL),
(69, '2024-00361-TG-0', 'Sanchez', 'Gabriel', 'Q', 'gabriel.raknchez@gmail.com', 'Male', '2005-03-01', 2, 5, NULL),
(70, '2024-00362-TG-0', 'Sequite', 'Kurt Laurence', 'X', 'kurtlaurencesequite23@gmail.com', 'Male', '2006-05-22', 2, 5, NULL),
(71, '2024-00364-TG-0', 'Tilog', 'Zyron Drei', 'S', 'tilogzyrondrei@gmail.com', 'Male', '2005-11-30', 2, 5, NULL),
(72, '2024-00365-TG-0', 'Tolentino', 'Vincent Johan', 'T', 'vincentjohantolentino@gmail.com', 'Male', '2005-05-06', 2, 5, NULL),
(73, '2024-00366-TG-0', 'Valila', 'Lhuise Gahbrielle', 'S', 'gahbie.valila@gmail.com', 'Male', '2006-09-28', 2, 5, NULL),
(74, '2024-00367-TG-0', 'Vasquez', 'Clark Justin', 'F', 'vasquezclarkjustin2006@gmail.com', 'Male', '2006-08-10', 2, 5, NULL),
(75, '2025-00101-TG-0', 'Abanang', 'Ruzzel Andrei Velasquez', 'Z', 'ruzzel.velasquez@pup.edu.ph', 'Male', '2005-04-18', 1, 5, NULL),
(76, '2025-00102-TG-0', 'Adto', 'Daniel Perez', 'I', 'daniel.perez@pup.edu.ph', 'Male', '2004-09-21', 1, 5, NULL),
(77, '2025-00103-TG-0', 'Aldeza', 'Gabriel Dathan Matienzo', 'O', 'gabriel.matienzo@pup.edu.ph', 'Male', '2005-06-05', 1, 5, NULL),
(78, '2025-00104-TG-0', 'Angco', 'Micaella Lucas', 'X', 'micaella.lucas@pup.edu.ph', 'Female', '2005-02-12', 1, 5, NULL),
(79, '2025-00105-TG-0', 'Arnocillo', 'Andre Santos', 'W', 'andre.santos@pup.edu.ph', 'Male', '2004-07-29', 1, 5, NULL),
(80, '2025-00106-TG-0', 'Boghialbal', 'Devan Samudio', 'N', 'devan.samudio@pup.edu.ph', 'Male', '2005-03-25', 1, 5, NULL),
(81, '2025-00107-TG-0', 'Botial', 'Christian Kim Tigtig', 'B', 'christian.tigtig@pup.edu.ph', 'Male', '2004-01-09', 1, 5, NULL),
(82, '2025-00108-TG-0', 'Caceres', 'Mark Kenneth Calamlam', 'S', 'mark.calamlam@pup.edu.ph', 'Male', '2003-10-22', 1, 5, NULL),
(83, '2025-00109-TG-0', 'Cho', 'Taisang Barances', 'J', 'taisang.barances@pup.edu.ph', 'Male', '2005-05-06', 1, 5, NULL),
(84, '2025-00110-TG-0', 'Cudera', 'Lorenz Samuel Yoayao', 'Q', 'lorenz.yoayao@pup.edu.ph', 'Male', '2004-11-30', 1, 5, NULL),
(85, '2025-00111-TG-0', 'Daza', 'Dilan Higino', 'D', 'dilan.higino@pup.edu.ph', 'Male', '2005-08-14', 1, 5, NULL),
(86, '2025-00112-TG-0', 'De Guzman', 'Steven Zantier Tamondong', 'V', 'steven.tamondong@pup.edu.ph', 'Male', '2004-03-11', 1, 5, NULL),
(87, '2025-00113-TG-0', 'Delos Santos', 'Kimberly Anne Nialas', 'Q', 'kimberly.nialas@pup.edu.ph', 'Female', '2005-12-02', 1, 5, NULL),
(88, '2025-00114-TG-0', 'Divinagracia', 'Floan Rainbow Petel', 'U', 'floan.petel@pup.edu.ph', 'Female', '2004-04-17', 1, 5, NULL),
(89, '2025-00115-TG-0', 'Efson', 'Jhon Marco Fernando', 'Z', 'jhon.fernando@pup.edu.ph', 'Male', '2005-07-28', 1, 5, NULL),
(90, '2025-00116-TG-0', 'Felipe', 'April Baria', 'P', 'april.baria@pup.edu.ph', 'Female', '2004-02-06', 1, 5, NULL),
(91, '2025-00117-TG-0', 'Fuenties', 'Dana Carlos', 'Z', 'dana.carlos@pup.edu.ph', 'Female', '2005-09-19', 1, 5, NULL),
(92, '2025-00118-TG-0', 'Gaococos', 'Angel Ces Tejada', 'F', 'angel.tejada@pup.edu.ph', 'Female', '2004-10-13', 1, 5, NULL),
(93, '2025-00119-TG-0', 'Gatchalian', 'Edward Daeo Dialo', 'B', 'edward.dialo@pup.edu.ph', 'Male', '2003-06-07', 1, 5, NULL),
(94, '2025-00120-TG-0', 'Glifonea', 'Alexander King', 'Q', 'alexander.king@pup.edu.ph', 'Male', '2004-05-25', 1, 5, NULL),
(95, '2025-00121-TG-0', 'Gutierrez', 'Ghail Nashane Sumagsay', 'A', 'ghail.sumagsay@pup.edu.ph', 'Female', '2005-03-03', 1, 5, NULL),
(96, '2025-00122-TG-0', 'Hicero', 'Austin Montañano', 'F', 'austin.montanano@pup.edu.ph', 'Male', '2004-07-10', 1, 5, NULL),
(97, '2025-00123-TG-0', 'Huertas', 'Erica Fajardo', 'B', 'erica.fajardo@pup.edu.ph', 'Female', '2005-01-15', 1, 5, NULL),
(98, '2025-00124-TG-0', 'Lorenzo', 'Caleb Miguel Escano', 'Q', 'caleb.escano@pup.edu.ph', 'Male', '2003-09-26', 1, 5, NULL),
(99, '2025-00125-TG-0', 'Magbanua', 'Julian Therese Abregana', 'Y', 'julian.abregana@pup.edu.ph', 'Female', '2004-08-20', 1, 5, NULL),
(100, '2025-00126-TG-0', 'Mansibang', 'Friyah Caszandra Bullecer', 'W', 'friyah.bullecer@pup.edu.ph', 'Female', '2005-11-11', 1, 5, NULL),
(101, '2025-00127-TG-0', 'Mansugong', 'Eegan Carl Abner', 'K', 'eegan.abner@pup.edu.ph', 'Male', '2004-12-18', 1, 5, NULL),
(102, '2025-00128-TG-0', 'Murillo', 'Jus Andyn Bonagantay', 'M', 'jus.bonagantay@pup.edu.ph', 'Male', '2003-10-30', 1, 5, NULL),
(103, '2025-00129-TG-0', 'Naron', 'Jhonas Jay', 'E', 'jhonas.jay@pup.edu.ph', 'Male', '2004-06-12', 1, 5, NULL),
(104, '2025-00130-TG-0', 'Paccial', 'Jerichos Celdas', 'L', 'jerichos.celdas@pup.edu.ph', 'Male', '2005-04-09', 1, 5, NULL),
(105, '2025-00131-TG-0', 'Pacer', 'Kim Justin Cortes', 'R', 'kim.cortes@pup.edu.ph', 'Male', '2004-02-22', 1, 5, NULL),
(106, '2025-00132-TG-0', 'Palite', 'Ephraim Villanueva', 'A', 'ephraim.villanueva@pup.edu.ph', 'Male', '2005-08-05', 1, 5, NULL),
(107, '2025-00133-TG-0', 'Pastrana', 'Noel Celerbro', 'E', 'noel.celerbro@pup.edu.ph', 'Male', '2003-11-14', 1, 5, NULL),
(108, '2025-00134-TG-0', 'Penid', 'Joshua Moril', 'T', 'joshua.moril@pup.edu.ph', 'Male', '2004-09-03', 1, 5, NULL),
(109, '2025-00135-TG-0', 'Pepito', 'Michael Rhey Arce', 'F', 'michael.arce@pup.edu.ph', 'Male', '2005-05-30', 1, 5, NULL),
(110, '2025-00136-TG-0', 'Portas', 'Jewel Jomer Nash Laureta', 'T', 'jewel.laureta@pup.edu.ph', 'Male', '2004-03-28', 1, 5, NULL),
(111, '2025-00137-TG-0', 'Rafael', 'Aaron Lemuel Requion', 'F', 'aaron.requion@pup.edu.ph', 'Male', '2005-07-07', 1, 5, NULL),
(112, '2025-00138-TG-0', 'Ramilo', 'Meijon Florence Fernandez', 'T', 'meijon.fernandez@pup.edu.ph', 'Female', '2004-01-26', 1, 5, NULL),
(113, '2025-00139-TG-0', 'Reli', 'Marco Dazo', 'C', 'marco.dazo@pup.edu.ph', 'Male', '2005-10-17', 1, 5, NULL),
(114, '2025-00140-TG-0', 'Resma', 'Jhon Philip Laureano', 'H', 'jhon.laureano@pup.edu.ph', 'Male', '2004-12-01', 1, 5, NULL),
(115, '2025-00141-TG-0', 'Rosales', 'Jermaine De Baraacor', 'F', 'jermaine.baraacor@pup.edu.ph', 'Male', '2005-02-27', 1, 5, NULL),
(116, '2025-00142-TG-0', 'Siladan', 'Jeremiah Armas', 'D', 'jeremiah.armas@pup.edu.ph', 'Male', '2004-04-04', 1, 5, NULL),
(117, '2025-00143-TG-0', 'Tapic', 'Neo Praecellus', 'Z', 'neotapic21@gmail.com', 'Male', '2005-12-03', 1, 5, NULL),
(118, '2025-00465- TG-0	', 'Traqueña', 'Lyka Ericka', 'P', 'traquena.lykaerica@pup.edu.ph', 'Female', '2005-08-08', 1, 5, NULL),
(119, '2025-00466-TG-0	', 'Varron', 'Avner Roi', 'Y', 'avnerroivarron11@gamil.com', 'Male', '2007-10-11', 1, 5, NULL),
(120, '2025-00467-TG-0', 'Villagarcia	', 'Dion Alexander', 'X', 'dionalexandervillagarcia@gmail.com', 'Male', '2006-03-03', 1, 5, NULL),
(121, '2025-00468-TG-0', 'Yulo', 'Thyonne Pierre', 'U', 'yulo.thyonnepierre@pup.edu.ph', 'Male', '2006-09-09', 1, 5, NULL),
(122, '2025-00469-TG-0	', 'Zagada', 'John Joshua', 'D', 'zagada.johnjoshua@pup.edu.ph', 'Male', '2005-10-10', 1, 5, NULL),
(123, '2025-00503-TG-0	', 'Salazar', 'Junior Cesar', 'J', 'salazarjc030@gmail.com', 'Male', '2007-05-25', 1, 5, NULL),
(124, '2025-00425-TG-0', 'Bacsal', 'Justin', 'L', 'justinbacsal35@gmail.com', 'Male', '2007-12-24', 1, 5, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tblterm`
--

CREATE TABLE `tblterm` (
  `term_id` int(11) NOT NULL,
  `term_code` varchar(20) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tblterm`
--

INSERT INTO `tblterm` (`term_id`, `term_code`, `start_date`, `end_date`, `deleted_at`) VALUES
(1, 'First Semester 2025', '2025-09-01', '2026-01-17', NULL),
(2, 'Second Semester 2025', '2026-02-09', '2026-06-21', NULL),
(3, 'Summer Term', '2026-06-29', '2026-08-08', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `tblcourse`
--
ALTER TABLE `tblcourse`
  ADD PRIMARY KEY (`course_id`),
  ADD UNIQUE KEY `course_code` (`course_code`),
  ADD KEY `dept_id` (`dept_id`);

--
-- Indexes for table `tblcourse_prerequisite`
--
ALTER TABLE `tblcourse_prerequisite`
  ADD PRIMARY KEY (`course_id`,`prereq_course_id`),
  ADD KEY `prereq_course_id` (`prereq_course_id`);

--
-- Indexes for table `tbldepartment`
--
ALTER TABLE `tbldepartment`
  ADD PRIMARY KEY (`dept_id`),
  ADD UNIQUE KEY `dept_code` (`dept_code`);

--
-- Indexes for table `tblenrollment`
--
ALTER TABLE `tblenrollment`
  ADD PRIMARY KEY (`enrollment_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `section_id` (`section_id`);

--
-- Indexes for table `tblinstructor`
--
ALTER TABLE `tblinstructor`
  ADD PRIMARY KEY (`instructor_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `dept_id` (`dept_id`);

--
-- Indexes for table `tblprogram`
--
ALTER TABLE `tblprogram`
  ADD PRIMARY KEY (`program_id`),
  ADD UNIQUE KEY `program_code` (`program_code`),
  ADD KEY `dept_id` (`dept_id`);

--
-- Indexes for table `tblroom`
--
ALTER TABLE `tblroom`
  ADD PRIMARY KEY (`room_id`),
  ADD UNIQUE KEY `room_code` (`room_code`);

--
-- Indexes for table `tblsection`
--
ALTER TABLE `tblsection`
  ADD PRIMARY KEY (`section_id`),
  ADD KEY `course_id` (`course_id`),
  ADD KEY `term_id` (`term_id`),
  ADD KEY `instructor_id` (`instructor_id`),
  ADD KEY `room_id` (`room_id`);

--
-- Indexes for table `tblstudent`
--
ALTER TABLE `tblstudent`
  ADD PRIMARY KEY (`student_id`),
  ADD UNIQUE KEY `student_no` (`student_no`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `program_id` (`program_id`);

--
-- Indexes for table `tblterm`
--
ALTER TABLE `tblterm`
  ADD PRIMARY KEY (`term_id`),
  ADD UNIQUE KEY `term_code` (`term_code`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `tblcourse`
--
ALTER TABLE `tblcourse`
  MODIFY `course_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT for table `tbldepartment`
--
ALTER TABLE `tbldepartment`
  MODIFY `dept_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `tblenrollment`
--
ALTER TABLE `tblenrollment`
  MODIFY `enrollment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `tblinstructor`
--
ALTER TABLE `tblinstructor`
  MODIFY `instructor_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `tblprogram`
--
ALTER TABLE `tblprogram`
  MODIFY `program_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `tblroom`
--
ALTER TABLE `tblroom`
  MODIFY `room_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `tblsection`
--
ALTER TABLE `tblsection`
  MODIFY `section_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `tblstudent`
--
ALTER TABLE `tblstudent`
  MODIFY `student_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=125;

--
-- AUTO_INCREMENT for table `tblterm`
--
ALTER TABLE `tblterm`
  MODIFY `term_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `tblcourse`
--
ALTER TABLE `tblcourse`
  ADD CONSTRAINT `tblcourse_ibfk_1` FOREIGN KEY (`dept_id`) REFERENCES `tbldepartment` (`dept_id`) ON UPDATE CASCADE;

--
-- Constraints for table `tblcourse_prerequisite`
--
ALTER TABLE `tblcourse_prerequisite`
  ADD CONSTRAINT `tblcourse_prerequisite_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `tblcourse` (`course_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `tblcourse_prerequisite_ibfk_2` FOREIGN KEY (`prereq_course_id`) REFERENCES `tblcourse` (`course_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `tblenrollment`
--
ALTER TABLE `tblenrollment`
  ADD CONSTRAINT `tblenrollment_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `tblstudent` (`student_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `tblenrollment_ibfk_2` FOREIGN KEY (`section_id`) REFERENCES `tblsection` (`section_id`) ON UPDATE CASCADE;

--
-- Constraints for table `tblinstructor`
--
ALTER TABLE `tblinstructor`
  ADD CONSTRAINT `tblinstructor_ibfk_1` FOREIGN KEY (`dept_id`) REFERENCES `tbldepartment` (`dept_id`) ON UPDATE CASCADE;

--
-- Constraints for table `tblprogram`
--
ALTER TABLE `tblprogram`
  ADD CONSTRAINT `tblprogram_ibfk_1` FOREIGN KEY (`dept_id`) REFERENCES `tbldepartment` (`dept_id`) ON UPDATE CASCADE;

--
-- Constraints for table `tblsection`
--
ALTER TABLE `tblsection`
  ADD CONSTRAINT `tblsection_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `tblcourse` (`course_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `tblsection_ibfk_2` FOREIGN KEY (`term_id`) REFERENCES `tblterm` (`term_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `tblsection_ibfk_3` FOREIGN KEY (`instructor_id`) REFERENCES `tblinstructor` (`instructor_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `tblsection_ibfk_4` FOREIGN KEY (`room_id`) REFERENCES `tblroom` (`room_id`) ON UPDATE CASCADE;

--
-- Constraints for table `tblstudent`
--
ALTER TABLE `tblstudent`
  ADD CONSTRAINT `tblstudent_ibfk_1` FOREIGN KEY (`program_id`) REFERENCES `tblprogram` (`program_id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
