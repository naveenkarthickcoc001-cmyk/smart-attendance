-- ============================================================
-- Smart Attendance System - Database Setup
-- Run this SQL in phpMyAdmin or MySQL CLI
-- ============================================================

-- Create & use the database
CREATE DATABASE IF NOT EXISTS smart_attendance CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smart_attendance;

-- ─────────────────────────────────────────────────────────────
-- Table: students
-- Stores registered student information
-- ─────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS students (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    name     VARCHAR(100) NOT NULL,
    roll_no  VARCHAR(20)  NOT NULL UNIQUE,
    dept     VARCHAR(100) NOT NULL,
    email    VARCHAR(100),
    phone    VARCHAR(15),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ─────────────────────────────────────────────────────────────
-- Table: attendance
-- Records daily attendance for each student
-- ─────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS attendance (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    date       DATE NOT NULL,
    status     ENUM('Present','Absent') NOT NULL DEFAULT 'Absent',
    marked_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_attendance (student_id, date),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─────────────────────────────────────────────────────────────
-- Sample Data: Students (8 students across 3 departments)
-- ─────────────────────────────────────────────────────────────
INSERT IGNORE INTO students (name, roll_no, dept, email, phone) VALUES
('Aarav Sharma',   'CSE001', 'Computer Science', 'aarav@college.edu',   '9876543210'),
('Priya Patel',    'CSE002', 'Computer Science', 'priya@college.edu',   '9876543211'),
('Rahul Verma',    'CSE003', 'Computer Science', 'rahul@college.edu',   '9876543212'),
('Sneha Gupta',    'ECE001', 'Electronics',      'sneha@college.edu',   '9876543213'),
('Karan Mehta',    'ECE002', 'Electronics',      'karan@college.edu',   '9876543214'),
('Ananya Singh',   'ME001',  'Mechanical',       'ananya@college.edu',  '9876543215'),
('Vikram Joshi',   'ME002',  'Mechanical',       'vikram@college.edu',  '9876543216'),
('Deepika Rao',    'CSE004', 'Computer Science', 'deepika@college.edu', '9876543217');

-- ─────────────────────────────────────────────────────────────
-- Sample Data: Attendance for April 2026 (22 working days)
-- Students 1,2,4,6 have good attendance; 3,5,7,8 have poor
-- ─────────────────────────────────────────────────────────────
INSERT IGNORE INTO attendance (student_id, date, status) VALUES
-- April 1
(1,'2026-04-01','Present'),(2,'2026-04-01','Present'),(3,'2026-04-01','Absent'),
(4,'2026-04-01','Present'),(5,'2026-04-01','Absent'), (6,'2026-04-01','Present'),
(7,'2026-04-01','Present'),(8,'2026-04-01','Absent'),
-- April 2
(1,'2026-04-02','Present'),(2,'2026-04-02','Present'),(3,'2026-04-02','Present'),
(4,'2026-04-02','Present'),(5,'2026-04-02','Absent'), (6,'2026-04-02','Present'),
(7,'2026-04-02','Absent'), (8,'2026-04-02','Absent'),
-- April 3
(1,'2026-04-03','Present'),(2,'2026-04-03','Absent'), (3,'2026-04-03','Absent'),
(4,'2026-04-03','Present'),(5,'2026-04-03','Present'),(6,'2026-04-03','Present'),
(7,'2026-04-03','Absent'), (8,'2026-04-03','Present'),
-- April 4
(1,'2026-04-04','Present'),(2,'2026-04-04','Present'),(3,'2026-04-04','Absent'),
(4,'2026-04-04','Present'),(5,'2026-04-04','Absent'), (6,'2026-04-04','Absent'),
(7,'2026-04-04','Present'),(8,'2026-04-04','Absent'),
-- April 7
(1,'2026-04-07','Present'),(2,'2026-04-07','Present'),(3,'2026-04-07','Absent'),
(4,'2026-04-07','Present'),(5,'2026-04-07','Absent'), (6,'2026-04-07','Present'),
(7,'2026-04-07','Absent'), (8,'2026-04-07','Absent'),
-- April 8
(1,'2026-04-08','Present'),(2,'2026-04-08','Present'),(3,'2026-04-08','Present'),
(4,'2026-04-08','Present'),(5,'2026-04-08','Absent'), (6,'2026-04-08','Present'),
(7,'2026-04-08','Absent'), (8,'2026-04-08','Present'),
-- April 9
(1,'2026-04-09','Present'),(2,'2026-04-09','Present'),(3,'2026-04-09','Absent'),
(4,'2026-04-09','Present'),(5,'2026-04-09','Present'),(6,'2026-04-09','Present'),
(7,'2026-04-09','Absent'), (8,'2026-04-09','Absent'),
-- April 10
(1,'2026-04-10','Present'),(2,'2026-04-10','Absent'), (3,'2026-04-10','Absent'),
(4,'2026-04-10','Present'),(5,'2026-04-10','Absent'), (6,'2026-04-10','Present'),
(7,'2026-04-10','Present'),(8,'2026-04-10','Absent'),
-- April 11
(1,'2026-04-11','Present'),(2,'2026-04-11','Present'),(3,'2026-04-11','Absent'),
(4,'2026-04-11','Present'),(5,'2026-04-11','Absent'), (6,'2026-04-11','Present'),
(7,'2026-04-11','Absent'), (8,'2026-04-11','Present'),
-- April 14
(1,'2026-04-14','Present'),(2,'2026-04-14','Present'),(3,'2026-04-14','Present'),
(4,'2026-04-14','Present'),(5,'2026-04-14','Absent'), (6,'2026-04-14','Absent'),
(7,'2026-04-14','Absent'), (8,'2026-04-14','Absent'),
-- April 15
(1,'2026-04-15','Present'),(2,'2026-04-15','Present'),(3,'2026-04-15','Absent'),
(4,'2026-04-15','Present'),(5,'2026-04-15','Present'),(6,'2026-04-15','Present'),
(7,'2026-04-15','Absent'), (8,'2026-04-15','Absent'),
-- April 16
(1,'2026-04-16','Present'),(2,'2026-04-16','Present'),(3,'2026-04-16','Absent'),
(4,'2026-04-16','Present'),(5,'2026-04-16','Absent'), (6,'2026-04-16','Present'),
(7,'2026-04-16','Present'),(8,'2026-04-16','Present'),
-- April 17
(1,'2026-04-17','Present'),(2,'2026-04-17','Absent'), (3,'2026-04-17','Absent'),
(4,'2026-04-17','Present'),(5,'2026-04-17','Absent'), (6,'2026-04-17','Present'),
(7,'2026-04-17','Absent'), (8,'2026-04-17','Absent'),
-- April 18
(1,'2026-04-18','Present'),(2,'2026-04-18','Present'),(3,'2026-04-18','Absent'),
(4,'2026-04-18','Present'),(5,'2026-04-18','Present'),(6,'2026-04-18','Present'),
(7,'2026-04-18','Absent'), (8,'2026-04-18','Present'),
-- April 21
(1,'2026-04-21','Present'),(2,'2026-04-21','Present'),(3,'2026-04-21','Absent'),
(4,'2026-04-21','Present'),(5,'2026-04-21','Absent'), (6,'2026-04-21','Present'),
(7,'2026-04-21','Present'),(8,'2026-04-21','Absent'),
-- April 22 (today)
(1,'2026-04-22','Present'),(2,'2026-04-22','Present'),(3,'2026-04-22','Absent'),
(4,'2026-04-22','Present'),(5,'2026-04-22','Absent'), (6,'2026-04-22','Present'),
(7,'2026-04-22','Absent'), (8,'2026-04-22','Present');
