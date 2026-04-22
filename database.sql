-- Smart Attendance System Database Schematic
CREATE DATABASE IF NOT EXISTS smart_attendance;
USE smart_attendance;

-- Table to store student information
CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    roll_no VARCHAR(20) NOT NULL UNIQUE,
    dept VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table to store daily attendance
CREATE TABLE IF NOT EXISTS attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    date DATE NOT NULL,
    status ENUM('Present', 'Absent') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    UNIQUE KEY unique_student_date (student_id, date)
);

-- Sample Data for initial testing
INSERT INTO students (name, roll_no, dept) VALUES
('Alice Smith', 'CSE101', 'Computer Science'),
('Bob Johnson', 'CSE102', 'Computer Science'),
('Charlie Brown', 'CSE103', 'Computer Science'),
('Diana Prince', 'ECE201', 'Electronics and Communication'),
('Evan Wright', 'ECE202', 'Electronics and Communication');

-- Sample Attendance (assuming testing happens mostly on the current day)
INSERT INTO attendance (student_id, date, status) VALUES
(1, CURDATE() - INTERVAL 2 DAY, 'Present'),
(2, CURDATE() - INTERVAL 2 DAY, 'Present'),
(3, CURDATE() - INTERVAL 2 DAY, 'Absent'),
(4, CURDATE() - INTERVAL 2 DAY, 'Present'),
(5, CURDATE() - INTERVAL 2 DAY, 'Present'),

(1, CURDATE() - INTERVAL 1 DAY, 'Present'),
(2, CURDATE() - INTERVAL 1 DAY, 'Absent'),
(3, CURDATE() - INTERVAL 1 DAY, 'Absent'),
(4, CURDATE() - INTERVAL 1 DAY, 'Present'),
(5, CURDATE() - INTERVAL 1 DAY, 'Absent');
