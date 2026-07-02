-- ============================================================
--  HIVE – Withdrawal & Security Patch
--  © DataHive Technologies (PTY) LTD
--  Run this in phpMyAdmin → hive_db → SQL tab
-- ============================================================

USE hive_db;

-- Seller wallet balance (updated when escrow is released)
ALTER TABLE users
  ADD COLUMN IF NOT EXISTS wallet_balance DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  ADD COLUMN IF NOT EXISTS wallet_locked  DECIMAL(10,2) NOT NULL DEFAULT 0.00;

-- Withdrawal requests
CREATE TABLE IF NOT EXISTS withdrawals (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT           NOT NULL,
    amount          DECIMAL(10,2) NOT NULL,
    method          ENUM('bank_transfer','payfast','fnb','standard_bank','absa','nedbank','capitec') DEFAULT 'bank_transfer',
    bank_name       VARCHAR(80)   DEFAULT NULL,
    account_holder  VARCHAR(120)  DEFAULT NULL,
    account_number  VARCHAR(30)   DEFAULT NULL,  -- stored encrypted in production
    branch_code     VARCHAR(10)   DEFAULT NULL,
    account_type    ENUM('cheque','savings','transmission') DEFAULT 'cheque',
    status          ENUM('pending','approved','processing','completed','rejected') DEFAULT 'pending',
    admin_note      VARCHAR(255)  DEFAULT NULL,
    requested_at    TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    processed_at    TIMESTAMP     NULL DEFAULT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Security: login attempt tracking (brute force protection)
CREATE TABLE IF NOT EXISTS login_attempts (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    ip_address  VARCHAR(45)  NOT NULL,
    email       VARCHAR(120) NOT NULL,
    attempted_at TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ip    (ip_address),
    INDEX idx_email (email)
) ENGINE=InnoDB;

-- Security: active sessions log
CREATE TABLE IF NOT EXISTS session_log (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT         NOT NULL,
    ip_address  VARCHAR(45) NOT NULL,
    user_agent  VARCHAR(255) DEFAULT NULL,
    logged_in_at TIMESTAMP  DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Security: audit trail for sensitive actions
CREATE TABLE IF NOT EXISTS audit_log (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT          DEFAULT NULL,
    action      VARCHAR(100) NOT NULL,
    description TEXT         DEFAULT NULL,
    ip_address  VARCHAR(45)  DEFAULT NULL,
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
