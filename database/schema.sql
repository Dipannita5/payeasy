-- ========================================================
-- PayEasy - Digital Mobile Banking (Educational Demo Project)
-- Database Schema
-- ========================================================
-- IMPORTANT: This schema is for a SIMULATED mobile financial
-- service used for learning purposes only. All money, balances
-- and transactions are fake/simulated. Do NOT connect this to
-- any real payment gateway or represent it as a real bank/MFS.
-- ========================================================

CREATE DATABASE IF NOT EXISTS payeasy_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE payeasy_db;

-- ------------------------------------------------------------
-- Table: users
-- ------------------------------------------------------------
CREATE TABLE users (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name       VARCHAR(100)      NOT NULL,
    mobile_number   VARCHAR(20)       NOT NULL,
    email           VARCHAR(150)      NOT NULL,
    password_hash   VARCHAR(255)      NOT NULL,
    balance         DECIMAL(14,2)     NOT NULL DEFAULT 500.00, -- demo starting balance
    role            ENUM('user','admin') NOT NULL DEFAULT 'user',
    status          ENUM('active','suspended') NOT NULL DEFAULT 'active',
    created_at      TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP
                                       ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_mobile (mobile_number),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Table: agents  (simulated cash-out agents)
-- ------------------------------------------------------------
CREATE TABLE agents (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agent_name      VARCHAR(100)      NOT NULL,
    agent_number    VARCHAR(20)       NOT NULL,
    location        VARCHAR(150)      DEFAULT NULL,
    balance         DECIMAL(14,2)     NOT NULL DEFAULT 100000.00,
    status          ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at      TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_agents_number (agent_number)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Table: transactions
-- ------------------------------------------------------------
CREATE TABLE transactions (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    transaction_id  VARCHAR(30)       NOT NULL,
    sender_id       INT UNSIGNED      DEFAULT NULL,
    receiver_id     INT UNSIGNED      DEFAULT NULL,
    agent_id        INT UNSIGNED      DEFAULT NULL,
    type            ENUM('send_money','cash_out','mobile_recharge','payment','deposit')
                                       NOT NULL,
    amount          DECIMAL(14,2)     NOT NULL,
    charge          DECIMAL(14,2)     NOT NULL DEFAULT 0.00,
    status          ENUM('pending','completed','failed') NOT NULL DEFAULT 'pending',
    note            VARCHAR(255)      DEFAULT NULL,
    created_at      TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_transactions_txid (transaction_id),
    KEY idx_tx_sender   (sender_id),
    KEY idx_tx_receiver (receiver_id),
    KEY idx_tx_type     (type),
    KEY idx_tx_created  (created_at),
    CONSTRAINT fk_tx_sender   FOREIGN KEY (sender_id)   REFERENCES users(id)  ON DELETE SET NULL,
    CONSTRAINT fk_tx_receiver FOREIGN KEY (receiver_id) REFERENCES users(id)  ON DELETE SET NULL,
    CONSTRAINT fk_tx_agent    FOREIGN KEY (agent_id)    REFERENCES agents(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Table: recharge_requests
-- ------------------------------------------------------------
CREATE TABLE recharge_requests (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED      NOT NULL,
    transaction_id  VARCHAR(30)       NOT NULL,
    operator        ENUM('GP','Robi','Banglalink','Teletalk','Airtel') NOT NULL,
    mobile_number   VARCHAR(20)       NOT NULL,
    amount          DECIMAL(10,2)     NOT NULL,
    status          ENUM('pending','completed','failed') NOT NULL DEFAULT 'pending',
    created_at      TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_recharge_user (user_id),
    CONSTRAINT fk_recharge_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_recharge_tx   FOREIGN KEY (transaction_id) REFERENCES transactions(transaction_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Sample / test data
-- ------------------------------------------------------------

-- Test users (password for both = "Test@1234")
-- Hash generated with PHP password_hash('Test@1234', PASSWORD_DEFAULT)
INSERT INTO users (full_name, mobile_number, email, password_hash, balance, role) VALUES
('Rafiq Islam',  '01711000001', 'rafiq@example.com',  '$2y$10$nKVNw/0HfHYn6P3EwzFOhuQ.GI67/XRsz6w0q/GY5sxAei5YFv.CK', 5000.00, 'user'),
('Admin User',   '01711000000', 'admin@example.com',  '$2y$10$nKVNw/0HfHYn6P3EwzFOhuQ.GI67/XRsz6w0q/GY5sxAei5YFv.CK', 0.00,    'admin');

-- Sample agent
INSERT INTO agents (agent_name, agent_number, location, balance) VALUES
('City Super Shop Agent', '01911000001', 'Dhanmondi, Dhaka', 200000.00);
