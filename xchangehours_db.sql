SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET NAMES utf8mb4;

-- Create and initialize the database
DROP DATABASE IF EXISTS `xchangehours_db`;
CREATE DATABASE `xchangehours_db`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;
USE `xchangehours_db`;


-- Table to store university names
CREATE TABLE `universities` (
  `university_id`   INT(11)      NOT NULL AUTO_INCREMENT,
  `university_name` VARCHAR(150) NOT NULL,
  PRIMARY KEY (`university_id`),
  UNIQUE KEY `uq_university_name` (`university_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table for departments linked to specific universities
CREATE TABLE `departments` (
  `department_id`   INT(11)      NOT NULL AUTO_INCREMENT,
  `department_name` VARCHAR(150) NOT NULL,
  `university_id`   INT(11)      NOT NULL,
  PRIMARY KEY (`department_id`),
  UNIQUE KEY `uq_dept_per_university` (`department_name`, `university_id`),
  KEY `idx_dept_university` (`university_id`),
  CONSTRAINT `fk_dept_university`
    FOREIGN KEY (`university_id`) REFERENCES `universities` (`university_id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table for subjects available for swapping
CREATE TABLE `subjects` (
  `subject_id`   INT(11)      NOT NULL AUTO_INCREMENT,
  `subject_name` VARCHAR(120) NOT NULL,
  PRIMARY KEY (`subject_id`),
  UNIQUE KEY `uq_subject_name` (`subject_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



-- Main user accounts table
CREATE TABLE `users` (
  `user_id`       INT(11)      NOT NULL AUTO_INCREMENT,
  `username`      VARCHAR(50)  NOT NULL,
  `password`      VARCHAR(255) NOT NULL,
  `full_name`     VARCHAR(100) NOT NULL,
  `university_id` INT(11)      DEFAULT NULL,
  `department_id` INT(11)      DEFAULT NULL,
  `semester`      VARCHAR(20)  DEFAULT NULL,
  `created_at`    TIMESTAMP    NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_username` (`username`),
  KEY `idx_user_university` (`university_id`),
  KEY `idx_user_department` (`department_id`),
  CONSTRAINT `fk_user_university`
    FOREIGN KEY (`university_id`) REFERENCES `universities` (`university_id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_user_department`
    FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table for tracking swap partners and instructors
CREATE TABLE `partners` (
  `partner_id`   INT(11)      NOT NULL AUTO_INCREMENT,
  `partner_name` VARCHAR(100) NOT NULL,
  `partner_role` VARCHAR(50)  DEFAULT 'Student/Instructor',
  PRIMARY KEY (`partner_id`),
  UNIQUE KEY `uq_partner_name` (`partner_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Transaction table to record time swap hours
CREATE TABLE `time_swaps` (
  `swap_id`          INT(11)              NOT NULL AUTO_INCREMENT,
  `user_id`          INT(11)              NOT NULL,
  `partner_id`       INT(11)              NOT NULL,
  `subject_id`       INT(11)              NOT NULL,
  `transaction_type` ENUM('earn','use')  NOT NULL,
  `hours`            INT(11)              NOT NULL,
  `swap_date`        DATE                 NOT NULL,
  `created_at`       TIMESTAMP            NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`swap_id`),
  KEY `idx_swap_user` (`user_id`),
  KEY `idx_swap_partner` (`partner_id`),
  KEY `idx_swap_subject` (`subject_id`),
  CONSTRAINT `chk_hours_positive` CHECK (`hours` > 0),
  CONSTRAINT `fk_swap_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_swap_partner`
    FOREIGN KEY (`partner_id`) REFERENCES `partners` (`partner_id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_swap_subject`
    FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`subject_id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ==========================================
-- 3. INSERT SAMPLE DATA
-- ==========================================

-- Insert sample universities
INSERT INTO `universities` (`university_id`, `university_name`) VALUES
(1, 'CUST'),
(2, 'AIR');

-- Insert sample departments
INSERT INTO `departments` (`department_id`, `department_name`, `university_id`) VALUES
(1, 'Computer Science', 1),
(2, 'Cyber Security',   2);

-- Insert sample subjects
INSERT INTO `subjects` (`subject_id`, `subject_name`) VALUES
(1, 'PHP & MySQL'),
(2, 'Web Designing'),
(3, 'Python Basics'),
(4, 'SQL'),
(5, 'C++');

-- Insert sample users
INSERT INTO `users` (`user_id`, `username`, `password`, `full_name`, `university_id`, `department_id`, `semester`) VALUES
(1, 'noor',  '1234', 'Noorulain Ahmed', 1, 1, '3rd Semester'),
(2, 'saadi', '1212', 'saad',            2, 2, '4th Semester');

-- Insert sample partners
INSERT INTO `partners` (`partner_id`, `partner_name`, `partner_role`) VALUES
(1, 'Ali Ahmed',   'Student/Instructor'),
(2, 'Fatima Khan', 'Student/Instructor'),
(3, 'Zain Raza',   'Student/Instructor'),
(4, 'sana',        'Student/Instructor'),
(5, 'hafsah',      'Student/Instructor');

-- Insert sample time swap logs
INSERT INTO `time_swaps` (`swap_id`, `user_id`, `partner_id`, `subject_id`, `transaction_type`, `hours`, `swap_date`) VALUES
(1, 1, 1, 1, 'earn', 3, '2026-06-01'),
(2, 1, 2, 2, 'earn', 2, '2026-06-03'),
(3, 1, 3, 3, 'use',  1, '2026-06-05'),
(4, 1, 4, 4, 'use',  2, '2026-06-09'),
(5, 1, 5, 5, 'use',  1, '2026-06-09');

-- ==========================================
-- 4. DATABASE VIEWS
-- ==========================================

-- View to get full details of all swaps using JOINS
CREATE OR REPLACE VIEW `v_swap_details` AS
SELECT
    ts.swap_id,
    u.user_id,
    u.full_name        AS user_name,
    uni.university_name,
    dep.department_name,
    p.partner_name,
    s.subject_name,
    ts.transaction_type,
    ts.hours,
    ts.swap_date
FROM time_swaps ts
JOIN users        u   ON ts.user_id    = u.user_id
JOIN partners     p   ON ts.partner_id = p.partner_id
JOIN subjects     s   ON ts.subject_id = s.subject_id
LEFT JOIN universities uni ON u.university_id = uni.university_id
LEFT JOIN departments  dep ON u.department_id = dep.department_id;

-- View to check teaching history (where user earned hours)
CREATE OR REPLACE VIEW `v_teaching_history` AS
SELECT user_id, user_name, partner_name, subject_name, hours, swap_date
FROM v_swap_details
WHERE transaction_type = 'earn';

-- View to check learning history (where user used hours)
CREATE OR REPLACE VIEW `v_learning_history` AS
SELECT user_id, user_name, partner_name, subject_name, hours, swap_date
FROM v_swap_details
WHERE transaction_type = 'use';

-- View to calculate total earned, used, and remaining balance per user
CREATE OR REPLACE VIEW `v_user_balance` AS
SELECT
    u.user_id,
    u.full_name,
    COALESCE(SUM(CASE WHEN ts.transaction_type = 'earn' THEN ts.hours END), 0) AS total_earned,
    COALESCE(SUM(CASE WHEN ts.transaction_type = 'use'  THEN ts.hours END), 0) AS total_used,
    COALESCE(SUM(CASE WHEN ts.transaction_type = 'earn' THEN ts.hours
                      WHEN ts.transaction_type = 'use'  THEN -ts.hours END), 0) AS net_balance
FROM users u
LEFT JOIN time_swaps ts ON u.user_id = ts.user_id
GROUP BY u.user_id, u.full_name;