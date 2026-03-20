-- LabSystem Database
-- ACLC College of Mandaue
-- Laboratory Attendance & PC Monitoring System

CREATE DATABASE IF NOT EXISTS lab_system;
USE lab_system;

-- Users Table (Teachers & Students)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_no VARCHAR(50) NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('teacher', 'student') NOT NULL DEFAULT 'student',
    course VARCHAR(100) NULL,
    year_level VARCHAR(20) NULL,
    section VARCHAR(50) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- PC Units Table
CREATE TABLE pc_units (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pc_number VARCHAR(20) NOT NULL UNIQUE,  -- e.g. PC-01, PC-02
    status ENUM('available', 'in_use', 'maintenance') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Sessions Table (who logged in to which PC)
CREATE TABLE sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    pc_id INT NOT NULL,
    time_in TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    time_out TIMESTAMP NULL,
    status ENUM('active', 'done') DEFAULT 'active',
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (pc_id) REFERENCES pc_units(id)
);

-- Attendance Table
CREATE TABLE attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    date DATE NOT NULL,
    status ENUM('present', 'absent') DEFAULT 'present',
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Insert default PCs (PC-01 to PC-30)
INSERT INTO pc_units (pc_number) VALUES
('PC-01'), ('PC-02'), ('PC-03'), ('PC-04'), ('PC-05'),
('PC-06'), ('PC-07'), ('PC-08'), ('PC-09'), ('PC-10'),
('PC-11'), ('PC-12'), ('PC-13'), ('PC-14'), ('PC-15'),
('PC-16'), ('PC-17'), ('PC-18'), ('PC-19'), ('PC-20'),
('PC-21'), ('PC-22'), ('PC-23'), ('PC-24'), ('PC-25'),
('PC-26'), ('PC-27'), ('PC-28'), ('PC-29'), ('PC-30');

-- Insert default Teacher account
-- Password: teacher123
INSERT INTO users (full_name, email, password, role) VALUES
('Teacher Admin', 'teacher@aclc.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher');
