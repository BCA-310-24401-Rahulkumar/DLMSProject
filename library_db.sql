-- ================================================================
--  DIGITAL LIBRARY MANAGEMENT SYSTEM — MySQL Database Schema
--  Run this file once in phpMyAdmin or MySQL CLI:
--  mysql -u root -p < library_db.sql
-- ================================================================

CREATE DATABASE IF NOT EXISTS digital_library
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE digital_library;

-- ----------------------------------------------------------------
-- TABLE: books
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS books (
  id          VARCHAR(20)  NOT NULL PRIMARY KEY,   -- e.g. B-01
  title       VARCHAR(255) NOT NULL,
  author      VARCHAR(150) NOT NULL,
  isbn        VARCHAR(20)  DEFAULT NULL,
  publisher   VARCHAR(150) DEFAULT NULL,
  cat         VARCHAR(80)  NOT NULL DEFAULT 'General',
  copies      INT          NOT NULL DEFAULT 1,
  available   INT          NOT NULL DEFAULT 1,
  year        YEAR         DEFAULT NULL,
  added_on    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

  CONSTRAINT chk_copies    CHECK (copies   >= 0),
  CONSTRAINT chk_available CHECK (available >= 0)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------
-- TABLE: members
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS members (
  id          VARCHAR(20)  NOT NULL PRIMARY KEY,   -- e.g. STU-01
  name        VARCHAR(150) NOT NULL,
  type        ENUM('Student','Faculty','Staff') NOT NULL DEFAULT 'Student',
  branch      VARCHAR(80)  DEFAULT NULL,
  sem         VARCHAR(10)  DEFAULT NULL,
  phone       VARCHAR(15)  DEFAULT NULL,
  email       VARCHAR(150) DEFAULT NULL,
  fine        DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  issued      INT          NOT NULL DEFAULT 0,      -- cached count
  joined_on   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------------------------------------------------
-- TABLE: issued_books
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS issued_books (
  id          INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
  member_id   VARCHAR(20)  NOT NULL,
  book_id     VARCHAR(20)  NOT NULL,
  issue_date  DATE         NOT NULL,
  due_date    DATE         NOT NULL,
  return_date DATE         DEFAULT NULL,
  remarks     TEXT         DEFAULT NULL,
  status      ENUM('Issued','Returned','Overdue') NOT NULL DEFAULT 'Issued',
  fine_paid   DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

  FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
  FOREIGN KEY (book_id)   REFERENCES books(id)   ON DELETE CASCADE,

  INDEX idx_member (member_id),
  INDEX idx_book   (book_id),
  INDEX idx_status (status)
) ENGINE=InnoDB;

-- ----------------------------------------------------------------
-- TABLE: activity_log  (audit trail shown on dashboard)
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS activity_log (
  id          INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
  type        ENUM('issue','return','add_book','add_member','delete','overdue') NOT NULL,
  description VARCHAR(255) NOT NULL,
  detail      VARCHAR(255) DEFAULT NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------------------------------------------------
-- TABLE: admins  (admin users for the system)
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS admins (
  id            INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(150) NOT NULL,
  email         VARCHAR(150) NOT NULL UNIQUE,
  password      VARCHAR(255) NOT NULL,
  dob           DATE         DEFAULT NULL,
  status        ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------------------------------------------------
-- TABLE: dashboard  (precomputed dashboard metrics)
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS dashboard (
  id            INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
  metric_key    VARCHAR(64)  NOT NULL UNIQUE,
  metric_label  VARCHAR(120) NOT NULL,
  metric_value  VARCHAR(255) NOT NULL DEFAULT '',
  details       TEXT         DEFAULT NULL,
  updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------------------------------------------------
-- TABLE: library_settings
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS library_settings (
  id               INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
  setting_key      VARCHAR(100) NOT NULL UNIQUE,
  setting_value    TEXT         NOT NULL,
  created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO library_settings (setting_key, setting_value)
VALUES
  ('library_name', 'College Library'),
  ('max_books_per_student', '3'),
  ('loan_period_days', '14'),
  ('fine_per_day', '5'),
  ('academic_year', '2025–26'),
  ('librarian_name', 'Prof. Rahul Kumar')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

INSERT INTO dashboard (metric_key, metric_label, metric_value, details)
VALUES
  ('total_books',   'Total Books',   '0', 'Number of books in inventory'),
  ('total_members', 'Total Members', '0', 'Registered library members'),
  ('issued_books',  'Issued Now',    '0', 'Books currently issued'),
  ('overdue_books', 'Overdue',       '0', 'Books past due date');

-- ----------------------------------------------------------------
-- SAMPLE DATA — delete these rows before going live
-- ----------------------------------------------------------------

