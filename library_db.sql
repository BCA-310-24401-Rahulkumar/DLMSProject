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
  id          VARCHAR(20)  NOT NULL PRIMARY KEY,   -- e.g. B-0041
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
  id          VARCHAR(20)  NOT NULL PRIMARY KEY,   -- e.g. STU-1023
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
-- SAMPLE DATA — delete these rows before going live
-- ----------------------------------------------------------------

