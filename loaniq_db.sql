-- ════════════════════════════════════════════════════════════
-- LoanIQ Database Schema v2.0 (Complete with all tables)
-- Import this in phpMyAdmin
-- ════════════════════════════════════════════════════════════

CREATE DATABASE IF NOT EXISTS loaniq_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE loaniq_db;

-- ── USERS (Login accounts: admin & officer) ──
DROP TABLE IF EXISTS users;
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','officer') DEFAULT 'officer',
  status ENUM('active','inactive') DEFAULT 'active',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ── EMPLOYEES (HR records — only admin can manage) ──
DROP TABLE IF EXISTS employees;
CREATE TABLE employees (
  id INT AUTO_INCREMENT PRIMARY KEY,
  emp_code VARCHAR(20) NOT NULL UNIQUE,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(150),
  phone VARCHAR(20),
  designation VARCHAR(80),
  department VARCHAR(80),
  salary DECIMAL(10,2) DEFAULT 0,
  joining_date DATE,
  status ENUM('active','inactive','terminated') DEFAULT 'active',
  notes TEXT,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ── CUSTOMERS ──
DROP TABLE IF EXISTS customers;
CREATE TABLE customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  cnic VARCHAR(20),
  phone VARCHAR(20),
  email VARCHAR(150),
  address TEXT,
  age INT,
  employment_type VARCHAR(50),
  monthly_income DECIMAL(12,2) DEFAULT 0,
  experience_years INT DEFAULT 0,
  credit_history ENUM('good','average','poor','none') DEFAULT 'none',
  existing_loans INT DEFAULT 0,
  dependents INT DEFAULT 0,
  property_owned TINYINT(1) DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ── LOAN APPLICATIONS ──
DROP TABLE IF EXISTS loan_applications;
CREATE TABLE loan_applications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  loan_amount DECIMAL(12,2) NOT NULL,
  purpose VARCHAR(100),
  tenure INT DEFAULT 12,
  interest_rate DECIMAL(5,2) DEFAULT 12.00,
  status ENUM('pending','approved','rejected','review') DEFAULT 'pending',
  officer_notes TEXT,
  decided_at DATETIME NULL,
  decided_by INT NULL,
  submitted_by INT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ── LOAN SCORES ──
DROP TABLE IF EXISTS loan_scores;
CREATE TABLE loan_scores (
  id INT AUTO_INCREMENT PRIMARY KEY,
  application_id INT NOT NULL UNIQUE,
  total_score INT DEFAULT 0,
  income_score INT DEFAULT 0,
  credit_score INT DEFAULT 0,
  employment_score INT DEFAULT 0,
  age_score INT DEFAULT 0,
  ratio_score INT DEFAULT 0,
  recommendation VARCHAR(20),
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ── SCORING CONFIG (admin can customize) ──
DROP TABLE IF EXISTS scoring_config;
CREATE TABLE scoring_config (
  id INT PRIMARY KEY DEFAULT 1,
  weight_income INT DEFAULT 25,
  weight_credit INT DEFAULT 25,
  weight_employment INT DEFAULT 20,
  weight_age INT DEFAULT 15,
  weight_ratio INT DEFAULT 15,
  threshold_approve INT DEFAULT 75,
  threshold_review INT DEFAULT 50,
  credit_good INT DEFAULT 25,
  credit_average INT DEFAULT 15,
  credit_poor INT DEFAULT 5,
  credit_none INT DEFAULT 10,
  bonus_property INT DEFAULT 3,
  bonus_noloan INT DEFAULT 2,
  penalty_loans INT DEFAULT 5,
  penalty_dependents INT DEFAULT 3,
  age_min INT DEFAULT 25,
  age_max INT DEFAULT 45,
  ratio_excellent DECIMAL(3,2) DEFAULT 0.30,
  ratio_good DECIMAL(3,2) DEFAULT 0.50,
  ratio_average DECIMAL(3,2) DEFAULT 0.70,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO scoring_config (id) VALUES (1);

-- ── ACTIVITY LOGS ──
DROP TABLE IF EXISTS activity_logs;
CREATE TABLE activity_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  action VARCHAR(255),
  target_type VARCHAR(50),
  target_id INT,
  details TEXT,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ── DATASET (training records from CSV) ──
DROP TABLE IF EXISTS dataset_records;
CREATE TABLE dataset_records (
  id INT AUTO_INCREMENT PRIMARY KEY,
  applicant_id VARCHAR(20),
  full_name VARCHAR(100),
  age INT,
  employment_type VARCHAR(50),
  monthly_income DECIMAL(12,2),
  credit_history VARCHAR(20),
  experience_years INT,
  loan_amount DECIMAL(12,2),
  loan_purpose VARCHAR(80),
  loan_tenure_months INT,
  existing_loans INT,
  dependents INT,
  property_owned TINYINT(1),
  loan_income_ratio DECIMAL(5,3),
  income_score INT,
  credit_score INT,
  employment_score INT,
  age_exp_score INT,
  ratio_score INT,
  total_ai_score INT,
  final_decision VARCHAR(20)
);

-- ════════════════════════════════════════════════════════════
-- DEMO DATA
-- ════════════════════════════════════════════════════════════

-- Demo users (passwords are hashed: admin123 / officer123)
INSERT INTO users (full_name, email, password, role) VALUES
('System Admin',  'admin@loaniq.com',   '$2y$10$LJDVqpwZIfmWLcK4SXg8seYaA/.H8XHe0wqb1FvJ3TRvADxMFPAT2', 'admin'),
('Salman Ahmed',  'officer@loaniq.com', '$2y$10$RxbEwYGT4OFFPZYqKHpc.OhHMhDLAlvOHvAYPdbPHbQDZ4Vg3bsCe', 'officer'),
('Ali Hassan',    'ali.hassan@loaniq.com', '$2y$10$RxbEwYGT4OFFPZYqKHpc.OhHMhDLAlvOHvAYPdbPHbQDZ4Vg3bsCe', 'officer');

-- Demo employees (managed by admin only)
INSERT INTO employees (emp_code, full_name, email, phone, designation, department, salary, joining_date, status) VALUES
('EMP-001', 'Salman Ahmed',    'salman@loaniq.com',  '0300-1111111', 'Senior Loan Officer',  'Loans Department',     85000, '2023-01-15', 'active'),
('EMP-002', 'Ali Hassan',      'ali@loaniq.com',     '0301-2222222', 'Loan Officer',         'Loans Department',     65000, '2023-03-20', 'active'),
('EMP-003', 'Sana Tariq',      'sana@loaniq.com',    '0302-3333333', 'Junior Loan Officer',  'Loans Department',     55000, '2024-01-10', 'active'),
('EMP-004', 'Bilal Khan',      'bilal@loaniq.com',   '0303-4444444', 'Branch Manager',       'Operations',           120000,'2022-08-05', 'active'),
('EMP-005', 'Ayesha Siddiqui', 'ayesha@loaniq.com',  '0304-5555555', 'Customer Service',     'Customer Support',     45000, '2024-06-12', 'active');

-- Demo customers
INSERT INTO customers (full_name, cnic, phone, email, address, age, employment_type, monthly_income, experience_years, credit_history, existing_loans, dependents, property_owned) VALUES
('Ahmed Khan',      '42201-1234567-1', '0300-1111111', 'ahmed.khan@email.com',  'Lahore', 35, 'government', 80000,  10, 'good',    0, 2, 1),
('Sara Malik',      '35202-9876543-2', '0301-2222222', 'sara.malik@email.com',  'Karachi',30, 'salaried',   55000,  5,  'average', 1, 1, 0),
('Bilal Ahmed',     '42101-5555555-3', '0302-3333333', 'bilal@email.com',       'Lahore', 42, 'business',   90000,  12, 'poor',    2, 3, 1),
('Ayesha Siddiqui', '42301-4444444-4', '0303-4444444', 'ayesha@email.com',      'Multan', 28, 'salaried',   60000,  4,  'good',    0, 0, 0),
('Usman Ali',       '42401-3333333-5', '0304-5555555', 'usman@email.com',       'Lahore', 25, 'freelance',  40000,  2,  'none',    1, 2, 0),
('Fatima Zahra',    '42501-2222222-6', '0305-6666666', 'fatima@email.com',      'Karachi',32, 'government', 75000,  8,  'good',    0, 1, 1),
('Hamza Sheikh',    '42601-1111111-7', '0306-7777777', 'hamza@email.com',       'Lahore', 48, 'business',   70000,  15, 'poor',    3, 4, 0),
('Nadia Hussain',   '42701-0000000-8', '0307-8888888', 'nadia@email.com',       'Karachi',29, 'salaried',   50000,  6,  'average', 1, 0, 0);

-- Demo applications with various statuses
INSERT INTO loan_applications (customer_id, loan_amount, purpose, tenure, status, created_at) VALUES
(1, 500000,  'Home Purchase',       24, 'approved', '2025-01-12 10:30:00'),
(2, 200000,  'Car Loan',            12, 'review',   '2025-01-14 14:20:00'),
(3, 750000,  'Business Expansion',  36, 'rejected', '2025-01-15 09:15:00'),
(4, 300000,  'Education',           18, 'approved', '2025-01-16 11:45:00'),
(5, 150000,  'Medical',             6,  'pending',  '2025-01-17 16:00:00'),
(6, 400000,  'Personal',            24, 'approved', '2025-01-18 13:30:00'),
(7, 900000,  'Home Purchase',       48, 'rejected', '2025-01-19 10:00:00'),
(8, 250000,  'Car Loan',            12, 'pending',  '2025-01-20 15:20:00');

-- Demo scores for the applications
INSERT INTO loan_scores (application_id, total_score, income_score, credit_score, employment_score, age_score, ratio_score, recommendation) VALUES
(1, 82, 20, 25, 20, 15, 15, 'Approve'),
(2, 67, 15, 15, 16, 13, 10, 'Review'),
(3, 43, 20, 5,  13, 15, 5,  'Reject'),
(4, 78, 15, 25, 16, 12, 15, 'Approve'),
(5, 55, 15, 10, 8,  10, 10, 'Review'),
(6, 72, 15, 25, 20, 15, 10, 'Approve'),
(7, 38, 15, 5,  13, 11, 0,  'Reject'),
(8, 61, 15, 15, 16, 12, 10, 'Review');
