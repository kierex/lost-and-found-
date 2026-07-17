-- SchoolFind Database Schema
-- Import this file via phpMyAdmin: create DB "school_lost_found", then Import this file.
-- IMPORTANT: After importing, log in to Admin > Settings to change the default admin password immediately.

CREATE DATABASE IF NOT EXISTS school_lost_found
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE school_lost_found;

-- -----------------------------------------------
-- Admins table
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS admins (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(150) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,       -- bcrypt hash only, never plaintext
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- -----------------------------------------------
-- Users table
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,      -- bcrypt hash only
    student_id  VARCHAR(50)  UNIQUE,
    phone       VARCHAR(30),
    profile_pic VARCHAR(255) DEFAULT NULL,
    status      ENUM('active','suspended')  DEFAULT 'active',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- -----------------------------------------------
-- Categories table
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
    id   INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    icon VARCHAR(50) NOT NULL DEFAULT 'fa-tag'
);

-- -----------------------------------------------
-- Items table
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS items (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT  NOT NULL,
    category_id   INT  NOT NULL,
    type          ENUM('lost','found')                              NOT NULL,
    title         VARCHAR(200)                                      NOT NULL,
    description   TEXT,
    location      VARCHAR(200),
    date_occurred DATE,
    image         VARCHAR(255) DEFAULT NULL,
    status        ENUM('pending','active','claimed','resolved')     DEFAULT 'pending',
    admin_note    TEXT         DEFAULT NULL,
    views         INT          DEFAULT 0,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

-- -----------------------------------------------
-- Claims table
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS claims (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    item_id      INT NOT NULL,
    claimant_id  INT NOT NULL,
    message      TEXT,
    status       ENUM('pending','approved','rejected') DEFAULT 'pending',
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id)     REFERENCES items(id) ON DELETE CASCADE,
    FOREIGN KEY (claimant_id) REFERENCES users(id) ON DELETE CASCADE
);

-- -----------------------------------------------
-- User Notifications table
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS notifications (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT          NOT NULL,
    title      VARCHAR(200) NOT NULL,
    message    TEXT,
    link_url   VARCHAR(500) DEFAULT NULL,
    is_read    TINYINT(1)   DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- -----------------------------------------------
-- Admin Notifications table (broadcast to all admins)
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS admin_notifications (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    title      VARCHAR(200) NOT NULL,
    message    TEXT,
    link_url   VARCHAR(500) DEFAULT NULL,
    is_read    TINYINT(1)   DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- -----------------------------------------------
-- Seed Data
-- -----------------------------------------------

-- Admin account — password is stored as a bcrypt hash.
-- Change the password immediately after first login via Admin > Settings.
INSERT INTO admins (name, email, password) VALUES
('Admin User', 'admin@schoolfind.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');

-- Student accounts — default password hash (change via profile after first login)
INSERT INTO users (name, email, password, student_id, phone, status) VALUES
('Alice Johnson', 'alice@student.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'STU-001', '555-1001', 'active'),
('Bob Martinez',  'bob@student.edu',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'STU-002', '555-1002', 'active'),
('Clara Smith',   'clara@student.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'STU-003', '555-1003', 'active'),
('David Lee',     'david@student.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'STU-004', '555-1004', 'active'),
('Emma Wilson',   'emma@student.edu',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'STU-005', '555-1005', 'active');

INSERT INTO categories (name, icon) VALUES
('Electronics',    'fa-laptop'),
('Clothing',       'fa-shirt'),
('Books & Notes',  'fa-book'),
('Bags & Wallets', 'fa-bag-shopping'),
('Jewelry',        'fa-gem'),
('ID & Cards',     'fa-id-card'),
('Keys',           'fa-key'),
('Sports Gear',    'fa-football'),
('Water Bottles',  'fa-bottle-water'),
('Other',          'fa-box-open');

INSERT INTO items (user_id, category_id, type, title, description, location, date_occurred, status) VALUES
(1, 1, 'lost',  'Black MacBook Pro 13"',     'Lost my laptop. Has a dent on the left corner.',               'Library 2nd Floor',         '2024-05-10', 'active'),
(2, 7, 'found', 'Set of House Keys',         'Found a key ring with 3 keys and a small red keychain.',       'Cafeteria',                 '2024-05-11', 'active'),
(3, 3, 'lost',  'Chemistry Lab Notebook',    'Blue spiral notebook with name inside front cover.',           'Science Building Room 204', '2024-05-09', 'active'),
(4, 2, 'found', 'Navy Blue Hoodie (Size M)', 'Found on gym bleachers. No name tag.',                         'Gymnasium',                 '2024-05-12', 'active'),
(5, 6, 'lost',  'Student ID Card',           'Lost ID card. Name: Emma Wilson Student #STU-005.',            'Parking Lot B',             '2024-05-08', 'claimed'),
(1, 5, 'found', 'Silver Bracelet',           'Thin silver bracelet found near the water fountain.',          'Main Corridor',             '2024-05-13', 'active'),
(2, 4, 'lost',  'Brown Leather Wallet',      'Brown bifold wallet with student ID and some cash.',           'Sports Field',              '2024-05-07', 'active'),
(3, 1, 'found', 'Wireless Earbuds (White)',  'Apple AirPods in white case. Found in library.',               'Library 1st Floor',         '2024-05-14', 'active'),
(4, 9, 'lost',  'Hydro Flask Water Bottle',  'Grey 32oz Hydro Flask with a sticker of a mountain on it.',   'Gym Locker Room',           '2024-05-06', 'resolved'),
(5, 8, 'found', 'Basketball',                'Wilson basketball found near court 2.',                        'Outdoor Courts',            '2024-05-15', 'active');
