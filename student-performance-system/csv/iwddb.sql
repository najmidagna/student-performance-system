-- ============================================================================
-- Student Performance Monitoring System - Complete Database Setup
-- Database Name: iwd_db
-- Generated: 2025-08-17 13:10:00
-- Compatible with MySQL/MariaDB (XAMPP) and PostgreSQL
-- ============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- Create database (uncomment if needed)
-- CREATE DATABASE IF NOT EXISTS `iwd_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE `iwd_db`;

-- ============================================================================
-- TABLE STRUCTURES
-- ============================================================================

-- Table structure for table `students`
DROP TABLE IF EXISTS `enrollments`;
DROP TABLE IF EXISTS `collaborative_notes`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `students`;
DROP TABLE IF EXISTS `courses`;

CREATE TABLE students (
    id INT(11) NOT NULL AUTO_INCREMENT,
    student_id VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255),
    program VARCHAR(100) NOT NULL,
    intake VARCHAR(100),
    cgpa DECIMAL(3,2) DEFAULT 0.00,
    completed_credits INT(11) DEFAULT 0,
    total_credits VARCHAR(100),
    status VARCHAR(100),
    PRIMARY KEY (id),
	UNIQUE KEY `student_id` (`student_id`),
    INDEX idx_program (program),
    INDEX idx_cgpa (cgpa)
	KEY `idx_status` (`status`),
)ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table structure for table `courses`
CREATE TABLE courses (
    id INT(11) NOT NULL AUTO_INCREMENT,
    course_code VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(255) NOT NULL,
    credits INT(11) NOT NULL DEFAULT 3,
    program VARCHAR(100) NOT NULL,
    semester VARCHAR(20) NOT NULL DEFAULT 'Fall',
    status VARCHAR(20) NOT NULL DEFAULT 'active',
    description TEXT,
    category VARCHAR(50) DEFAULT 'Core',
    PRIMARY KEY (id),
	UNIQUE KEY `course_code` (`course_code`),
    INDEX idx_program (program),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table structure for table `enrollments`
CREATE TABLE enrollments (
    id INT(11) NOT NULL AUTO_INCREMENT,
    student_id INT(11) NOT NULL,
    course_id INT(11) NOT NULL,
    grade VARCHAR(5),
    status VARCHAR(20),
    semester VARCHAR(20),
    PRIMARY KEY (id),
    UNIQUE KEY `student_course` (`student_id`, `course_id`),
  KEY `idx_student_id` (`student_id`),
  KEY `idx_course_id` (`course_id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `enrollments_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `enrollments_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE
)ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table structure for table `collaborative_notes`
CREATE TABLE `collaborative_notes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `author_name` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `note_type` varchar(50) NOT NULL DEFAULT 'general',
  `is_private` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_student_id` (`student_id`),
  KEY `idx_note_type` (`note_type`),
  CONSTRAINT `collaborative_notes_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table structure for table `notifications`
CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(50) NOT NULL DEFAULT 'info',
  `severity` varchar(20) NOT NULL DEFAULT 'medium',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `is_dismissed` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `read_at` timestamp NULL DEFAULT NULL,
  `dismissed_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_is_read` (`is_read`),
  KEY `idx_type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE exemptions (
    id INT(11) NOT NULL AUTO_INCREMENT,
    student_id INT(11) NOT NULL,
    course_id INT(11) NOT NULL,
    status VARCHAR(100),
    PRIMARY KEY (id),
    INDEX idx_student_id (student_id),
    INDEX idx_course_id (course_id),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
)ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE grades_scale (
    grade VARCHAR(5) NOT NULL,
    grade_point DECIMAL(3,2) NOT NULL,
    PRIMARY KEY (grade)
)ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert collaborative notes for live chat
INSERT INTO `collaborative_notes` (`student_id`, `author_name`, `content`, `note_type`, `is_private`) VALUES
(1, 'Anya Taylor-Joy', 'Working on final project for Application Development. Need help with database integration.', 'academic', 0),
(2, 'Emma Stone', 'Great discussion in Software Engineering class today about Agile methodologies.', 'general', 0),
(3, 'Ryan Gosling', 'Struggling with Computing Mathematics. Could use study group help.', 'academic', 0),
(4, 'Taylor Swift', 'Business Analytics assignment due next week. Anyone want to form study group?', 'academic', 0),
(5, 'Zendaya Coleman', 'Engineering Physics lab was challenging but rewarding.', 'academic', 0),
(1, 'Programme Leader', 'Reminder: Mid-semester evaluations start next week.', 'announcement', 0),
(2, 'Emma Stone', 'Thanks everyone for the collaborative session yesterday!', 'general', 0),
(6, 'Chris Evans', 'Computer Networks assignment requires team collaboration. Anyone interested?', 'academic', 0);

-- Insert smart notifications
INSERT INTO `notifications` (`user_id`, `title`, `message`, `type`, `severity`, `is_read`) VALUES
('admin', 'Academic Intervention Required', 'Ryan Gosling (A0003) requires immediate academic counseling - CGPA dropped to 1.95', 'probation_alert', 'high', 0),
('admin', 'Graduation Milestone Achievement', 'Emma Stone and Anya Taylor-Joy completed all requirements for May 2025 graduation', 'graduation_eligibility', 'medium', 0),
('admin', 'Dean''s List Recognition', '6 students qualify for Dean''s List with CGPA ≥ 3.75', 'deans_list', 'medium', 0),
('admin', 'Course Registration Deadline', 'Spring 2025 course registration closes in 3 days', 'registration', 'medium', 0),
('admin', 'System Maintenance', 'Scheduled maintenance on Sunday 2:00 AM - 4:00 AM', 'system', 'low', 0),
('admin', 'New Course Available', 'XBCS4533N - Cybersecurity Fundamentals now open for enrollment', 'course_update', 'medium', 0),
('admin', 'Scholarship Application', 'Merit-based scholarship applications due by end of month', 'scholarship', 'medium', 0),
('admin', 'Final Exam Schedule', 'Final examination timetable published on student portal', 'exam_schedule', 'medium', 1);
