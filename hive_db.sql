-- ============================================================
--  HIVE C2C Platform – Database Schema
--  © DataHive Technologies (PTY) LTD
--  Import via phpMyAdmin or: mysql -u root hive_db < hive_db.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS hive_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hive_db;

-- USERS
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(60)  NOT NULL UNIQUE,
    email       VARCHAR(120) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    full_name   VARCHAR(120) NOT NULL,
    phone       VARCHAR(20)  DEFAULT NULL,
    whatsapp    VARCHAR(20)  DEFAULT NULL,
    bio         TEXT         DEFAULT NULL,
    is_verified TINYINT(1)   DEFAULT 0,
    role        ENUM('buyer','seller','admin') DEFAULT 'buyer',
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- CATEGORIES
CREATE TABLE IF NOT EXISTS categories (
    id   INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    icon VARCHAR(50) DEFAULT 'tag'
) ENGINE=InnoDB;

INSERT IGNORE INTO categories (id, name, icon) VALUES
(1,'Electronics','cpu'),
(2,'Designer Apparel','tshirt'),
(3,'Furniture','couch'),
(4,'Crafts & Art','paint-brush'),
(5,'Books','book'),
(6,'Other','box');

-- LISTINGS  (seller contact details stored per listing)
CREATE TABLE IF NOT EXISTS listings (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    seller_id       INT           NOT NULL,
    category_id     INT           NOT NULL,
    title           VARCHAR(180)  NOT NULL,
    description     TEXT,
    price           DECIMAL(10,2) NOT NULL,
    condition_      ENUM('new','like_new','good','fair','poor') DEFAULT 'good',
    image           VARCHAR(255)  DEFAULT 'placeholder.jpg',
    location        VARCHAR(100)  DEFAULT NULL,
    contact_phone   VARCHAR(20)   DEFAULT NULL,
    contact_whatsapp VARCHAR(20)  DEFAULT NULL,
    contact_email   VARCHAR(120)  DEFAULT NULL,
    contact_note    VARCHAR(255)  DEFAULT NULL,
    status          ENUM('active','sold','removed') DEFAULT 'active',
    created_at      TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (seller_id)   REFERENCES users(id)      ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ORDERS / ESCROW
CREATE TABLE IF NOT EXISTS orders (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    listing_id    INT           NOT NULL,
    buyer_id      INT           NOT NULL,
    seller_id     INT           NOT NULL,
    amount        DECIMAL(10,2) NOT NULL,
    escrow_status ENUM('held','released','refunded') DEFAULT 'held',
    order_status  ENUM('pending','confirmed','shipped','delivered','disputed','cancelled') DEFAULT 'pending',
    created_at    TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE,
    FOREIGN KEY (buyer_id)   REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (seller_id)  REFERENCES users(id)    ON DELETE CASCADE
) ENGINE=InnoDB;

-- PAYMENTS (sandbox simulation — never stores real card data)
CREATE TABLE IF NOT EXISTS payments (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    order_id        INT           NOT NULL,
    cardholder_name VARCHAR(120)  NOT NULL,
    card_last4      CHAR(4)       NOT NULL,
    card_brand      VARCHAR(20)   DEFAULT NULL,
    amount          DECIMAL(10,2) NOT NULL,
    currency        CHAR(3)       DEFAULT 'ZAR',
    status          ENUM('success','failed','pending') DEFAULT 'pending',
    transaction_ref VARCHAR(64)   DEFAULT NULL,
    paid_at         TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- CONTACT / REACH OUT REQUESTS
CREATE TABLE IF NOT EXISTS contact_requests (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(120) NOT NULL,
    email      VARCHAR(120) NOT NULL,
    subject    VARCHAR(180) DEFAULT NULL,
    message    TEXT         NOT NULL,
    status     ENUM('new','read','resolved') DEFAULT 'new',
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- REVIEWS
CREATE TABLE IF NOT EXISTS reviews (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    reviewer_id INT     NOT NULL,
    seller_id   INT     NOT NULL,
    order_id    INT     NOT NULL,
    rating      TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment     TEXT    DEFAULT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reviewer_id) REFERENCES users(id)   ON DELETE CASCADE,
    FOREIGN KEY (seller_id)   REFERENCES users(id)   ON DELETE CASCADE,
    FOREIGN KEY (order_id)    REFERENCES orders(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

-- DEMO ADMIN  (password: Admin@1234)
INSERT IGNORE INTO users (id, username, email, password, full_name, role, is_verified)
VALUES (1, 'hivadmin', 'admin@hive.co.za',
    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'Hive Administrator', 'admin', 1);
