-- =====================================================
-- Smart Gas Cylinder and Water Bottle Swap Platform
-- Database Schema for Multi-Company System
-- Supports: Kigaligas, Hash Gas, Meru Gas, Jibu Gas, etc.
-- Cylinder Sizes: 6kg, 12kg, 15kg, etc.
-- =====================================================

-- Drop tables if they exist (for fresh setup)
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS swap_transactions;
DROP TABLE IF EXISTS swap_vouchers;
DROP TABLE IF EXISTS user_cylinders;
DROP TABLE IF EXISTS cylinders;
DROP TABLE IF EXISTS cylinder_types;
DROP TABLE IF EXISTS branch_staff;
DROP TABLE IF EXISTS branches;
DROP TABLE IF EXISTS companies;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS notifications;
SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- CORE TABLES
-- =====================================================

-- Users table: Customers, Staff, Admins
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255) NOT NULL,
    phone VARCHAR(20) UNIQUE NOT NULL,
    email VARCHAR(255) UNIQUE,
    national_id VARCHAR(50) UNIQUE,
    password_hash VARCHAR(255), -- For login (optional for customers)
    role ENUM('customer', 'staff', 'company_admin', 'platform_admin') DEFAULT 'customer',
    company_id INT NULL, -- NULL for customers, FK to companies for staff/admins
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_phone (phone),
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_company (company_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Companies table: Kigaligas, Hash Gas, Meru Gas, Jibu Gas, etc.
CREATE TABLE companies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) UNIQUE NOT NULL, -- e.g., "Kigaligas", "Hash Gas", "Meru Gas", "Jibu Gas"
    code VARCHAR(20) UNIQUE NOT NULL, -- e.g., "KIGALIGAS", "HASH", "MERU", "JIBU"
    description TEXT,
    contact_phone VARCHAR(20),
    contact_email VARCHAR(255),
    logo_url VARCHAR(500),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Cylinder Types: Different sizes per company
-- Example: Kigaligas 6kg, Kigaligas 12kg, Hash Gas 6kg, Hash Gas 12kg
CREATE TABLE cylinder_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_id INT NOT NULL,
    name VARCHAR(100) NOT NULL, -- e.g., "6kg LPG", "12kg LPG"
    capacity_kg DECIMAL(5,2) NOT NULL, -- 6.00, 12.00, 15.00
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
    UNIQUE KEY unique_company_type (company_id, name),
    INDEX idx_company (company_id),
    INDEX idx_capacity (capacity_kg)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Branches: Physical locations of each company
CREATE TABLE branches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_id INT NOT NULL,
    name VARCHAR(255) NOT NULL, -- e.g., "Kigaligas Kigali Branch", "Hash Gas Gisenyi Branch"
    district VARCHAR(100) NOT NULL, -- e.g., "Kigali", "Musanze", "Rubavu"
    sector VARCHAR(100),
    cell VARCHAR(100),
    address TEXT,
    location_lat DECIMAL(10, 8),
    location_lng DECIMAL(11, 8),
    contact_phone VARCHAR(20),
    contact_email VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
    INDEX idx_company (company_id),
    INDEX idx_district (district),
    INDEX idx_location (location_lat, location_lng)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Branch Staff: Link staff users to branches
CREATE TABLE branch_staff (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    branch_id INT NOT NULL,
    position VARCHAR(100), -- e.g., "Manager", "Clerk", "Operator"
    is_active BOOLEAN DEFAULT TRUE,
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE CASCADE,
    UNIQUE KEY unique_staff_branch (user_id, branch_id),
    INDEX idx_user (user_id),
    INDEX idx_branch (branch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Cylinders: Physical gas cylinders in the system
CREATE TABLE cylinders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_id INT NOT NULL,
    cylinder_type_id INT NOT NULL,
    serial_number VARCHAR(100) UNIQUE NOT NULL, -- Unique serial number on physical cylinder
    current_branch_id INT NULL, -- NULL if with customer, FK to branches if in branch
    status ENUM('in_branch', 'with_customer', 'reserved', 'maintenance', 'lost', 'decommissioned') DEFAULT 'in_branch',
    blockchain_token_id VARCHAR(100) NULL, -- Maps to blockchain token ID
    last_inspection_date DATE,
    next_inspection_date DATE,
    purchase_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
    FOREIGN KEY (cylinder_type_id) REFERENCES cylinder_types(id) ON DELETE CASCADE,
    FOREIGN KEY (current_branch_id) REFERENCES branches(id) ON DELETE SET NULL,
    INDEX idx_serial (serial_number),
    INDEX idx_company (company_id),
    INDEX idx_type (cylinder_type_id),
    INDEX idx_branch (current_branch_id),
    INDEX idx_status (status),
    INDEX idx_blockchain_token (blockchain_token_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- User Cylinders: Track which customer currently has which cylinder
CREATE TABLE user_cylinders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    cylinder_id INT NOT NULL,
    branch_id INT NOT NULL, -- Branch where customer got the cylinder
    status ENUM('active', 'returned', 'lost', 'swapped') DEFAULT 'active',
    issued_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    returned_at TIMESTAMP NULL,
    notes TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (cylinder_id) REFERENCES cylinders(id) ON DELETE CASCADE,
    FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_cylinder (cylinder_id),
    INDEX idx_branch (branch_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Swap Vouchers: QR code vouchers for cylinder swaps
CREATE TABLE swap_vouchers (
    id VARCHAR(36) PRIMARY KEY, -- UUID format
    user_id INT NOT NULL,
    company_id INT NOT NULL, -- Company of the deposited cylinder
    cylinder_type_id INT NOT NULL, -- Type of cylinder deposited (6kg, 12kg, etc.)
    source_branch_id INT NOT NULL, -- Branch where customer deposited
    destination_branch_id INT NULL, -- NULL = any branch of same company, or pre-selected branch
    destination_company_id INT NULL, -- NULL = same company, or different company for cross-company swap
    deposited_cylinder_id INT NOT NULL, -- The actual cylinder deposited
    qr_code_path VARCHAR(500), -- Path/URL to QR code image
    qr_code_data TEXT, -- The actual QR code data (UUID or URL)
    status ENUM('created', 'used', 'expired', 'cancelled') DEFAULT 'created',
    expires_at TIMESTAMP NOT NULL, -- Voucher expiry (e.g., 30 days)
    redeemed_at TIMESTAMP NULL,
    redeemed_branch_id INT NULL, -- Branch where voucher was redeemed
    redeemed_cylinder_id INT NULL, -- Cylinder given to customer at destination
    created_by_user_id INT NOT NULL, -- Staff member who created the voucher
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
    FOREIGN KEY (cylinder_type_id) REFERENCES cylinder_types(id) ON DELETE CASCADE,
    FOREIGN KEY (source_branch_id) REFERENCES branches(id) ON DELETE CASCADE,
    FOREIGN KEY (destination_branch_id) REFERENCES branches(id) ON DELETE SET NULL,
    FOREIGN KEY (destination_company_id) REFERENCES companies(id) ON DELETE SET NULL,
    FOREIGN KEY (deposited_cylinder_id) REFERENCES cylinders(id) ON DELETE CASCADE,
    FOREIGN KEY (redeemed_branch_id) REFERENCES branches(id) ON DELETE SET NULL,
    FOREIGN KEY (redeemed_cylinder_id) REFERENCES cylinders(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by_user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_status (status),
    INDEX idx_qr_data (qr_code_data(100)),
    INDEX idx_expires (expires_at),
    INDEX idx_company (company_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Swap Transactions: Audit trail of all swap activities
CREATE TABLE swap_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    swap_voucher_id VARCHAR(36) NOT NULL,
    action ENUM('deposit', 'redemption', 'cancellation') NOT NULL,
    branch_id INT NOT NULL,
    cylinder_id INT NULL, -- NULL for cancellation
    user_id INT NOT NULL, -- Customer
    performed_by_user_id INT NOT NULL, -- Staff member
    blockchain_tx_hash VARCHAR(100) NULL, -- Hash of blockchain transaction
    blockchain_block_number INT NULL,
    notes TEXT,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (swap_voucher_id) REFERENCES swap_vouchers(id) ON DELETE CASCADE,
    FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE CASCADE,
    FOREIGN KEY (cylinder_id) REFERENCES cylinders(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (performed_by_user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_voucher (swap_voucher_id),
    INDEX idx_action (action),
    INDEX idx_branch (branch_id),
    INDEX idx_blockchain_hash (blockchain_tx_hash),
    INDEX idx_timestamp (timestamp)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Notifications: SMS and Email notifications
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    swap_voucher_id VARCHAR(36) NULL,
    channel ENUM('sms', 'email', 'push') NOT NULL,
    recipient VARCHAR(255) NOT NULL, -- Phone number or email
    subject VARCHAR(255), -- For email
    message TEXT NOT NULL,
    qr_code_url VARCHAR(500), -- Link to QR code
    status ENUM('pending', 'sent', 'failed', 'delivered') DEFAULT 'pending',
    provider_response TEXT, -- Response from SMS/Email provider
    sent_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (swap_voucher_id) REFERENCES swap_vouchers(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_status (status),
    INDEX idx_channel (channel),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- SAMPLE DATA (for testing)
-- =====================================================

-- Insert real gas companies operating in Rwanda
INSERT INTO companies (name, code, description, contact_phone, contact_email) VALUES
('Société Pétrolière (SP)', 'SP', 'Leading oil marketing company in Rwanda, established 1967. Operates 63 service stations and major LPG distributor.', '+250788123456', 'info@sp.rw'),
('Oryx Energies Rwanda', 'ORYX', 'Operating since 2015, supplies LPG and hydrocarbon products. 17 service stations nationwide.', '+250788234567', 'info@oryxenergies.rw'),
('Tahacel Ltd', 'TAHACEL', 'LPG cooking gas distributor, founded 2018. Focuses on affordable LPG solutions.', '+250788345678', 'info@tahacel.rw'),
('Kigaligas', 'KIGALIGAS', 'Local gas provider in Rwanda', '+250788456789', 'info@kigaligas.rw'),
('Hash Gas', 'HASH', 'Quality gas solutions provider', '+250788567890', 'info@hashgas.rw'),
('Meru Gas', 'MERU', 'Reliable gas services', '+250788678901', 'info@merugas.rw'),
('Jibu Gas', 'JIBU', 'Affordable gas for everyone', '+250788789012', 'info@jibugas.rw');

-- Insert cylinder types for each company
-- Société Pétrolière (SP) - Major distributor, offers all sizes
INSERT INTO cylinder_types (company_id, name, capacity_kg, description) VALUES
(1, '6kg LPG', 6.00, 'Standard 6kg cylinder'),
(1, '12kg LPG', 12.00, 'Standard 12kg cylinder'),
(1, '15kg LPG', 15.00, 'Large 15kg cylinder');

-- Oryx Energies Rwanda
INSERT INTO cylinder_types (company_id, name, capacity_kg, description) VALUES
(2, '6kg LPG', 6.00, 'Standard 6kg cylinder'),
(2, '12kg LPG', 12.00, 'Standard 12kg cylinder'),
(2, '15kg LPG', 15.00, 'Large 15kg cylinder');

-- Tahacel Ltd
INSERT INTO cylinder_types (company_id, name, capacity_kg, description) VALUES
(3, '6kg LPG', 6.00, 'Standard 6kg cylinder'),
(3, '12kg LPG', 12.00, 'Standard 12kg cylinder');

-- Kigaligas
INSERT INTO cylinder_types (company_id, name, capacity_kg, description) VALUES
(4, '6kg LPG', 6.00, 'Standard 6kg cylinder'),
(4, '12kg LPG', 12.00, 'Standard 12kg cylinder');

-- Hash Gas
INSERT INTO cylinder_types (company_id, name, capacity_kg, description) VALUES
(5, '6kg LPG', 6.00, 'Standard 6kg cylinder'),
(5, '12kg LPG', 12.00, 'Standard 12kg cylinder');

-- Meru Gas
INSERT INTO cylinder_types (company_id, name, capacity_kg, description) VALUES
(6, '6kg LPG', 6.00, 'Standard 6kg cylinder'),
(6, '12kg LPG', 12.00, 'Standard 12kg cylinder'),
(6, '15kg LPG', 15.00, 'Large 15kg cylinder');

-- Jibu Gas
INSERT INTO cylinder_types (company_id, name, capacity_kg, description) VALUES
(7, '6kg LPG', 6.00, 'Standard 6kg cylinder'),
(7, '12kg LPG', 12.00, 'Standard 12kg cylinder');

-- Insert sample branches (distributed across Rwanda's 30 districts)
INSERT INTO branches (company_id, name, district, sector, address, contact_phone) VALUES
-- Société Pétrolière (SP) branches - Company ID 1 - Major distributor
(1, 'SP Kigali Main', 'Gasabo', 'Remera', 'KG 123 St, Kigali', '+250788111111'),
(1, 'SP Musanze', 'Musanze', 'Muhoza', 'Main Road, Musanze', '+250788111112'),
(1, 'SP Rubavu', 'Rubavu', 'Gisenyi', 'Lake Kivu Road, Rubavu', '+250788111113'),
(1, 'SP Huye', 'Huye', 'Butare', 'University Road, Huye', '+250788111114'),
(1, 'SP Nyagatare', 'Nyagatare', 'Nyagatare', 'Main Street, Nyagatare', '+250788111115'),

-- Oryx Energies branches - Company ID 2
(2, 'Oryx Energies Kigali', 'Kicukiro', 'Kicukiro', 'KG 456 St, Kigali', '+250788222221'),
(2, 'Oryx Energies Muhanga', 'Muhanga', 'Muhanga', 'Town Center, Muhanga', '+250788222222'),
(2, 'Oryx Energies Rwamagana', 'Rwamagana', 'Rwamagana', 'Main Road, Rwamagana', '+250788222223'),

-- Tahacel branches - Company ID 3
(3, 'Tahacel Kigali', 'Nyarugenge', 'Nyarugenge', 'KG 789 St, Kigali', '+250788333331'),
(3, 'Tahacel Gicumbi', 'Gicumbi', 'Gicumbi', 'Town Center, Gicumbi', '+250788333332'),
(3, 'Tahacel Kamonyi', 'Kamonyi', 'Kamonyi', 'Main Street, Kamonyi', '+250788333333'),

-- Kigaligas branches - Company ID 4
(4, 'Kigaligas Kigali', 'Gasabo', 'Gasabo', 'KG 321 St, Kigali', '+250788444441'),
(4, 'Kigaligas Burera', 'Burera', 'Burera', 'Town Center, Burera', '+250788444442'),

-- Hash Gas branches - Company ID 5
(5, 'Hash Gas Kigali', 'Kicukiro', 'Kicukiro', 'KG 654 St, Kigali', '+250788555551'),
(5, 'Hash Gas Rulindo', 'Rulindo', 'Rulindo', 'Main Road, Rulindo', '+250788555552'),

-- Meru Gas branches - Company ID 6
(6, 'Meru Gas Kigali', 'Nyarugenge', 'Nyarugenge', 'KG 987 St, Kigali', '+250788666661'),
(6, 'Meru Gas Gakenke', 'Gakenke', 'Gakenke', 'Town Center, Gakenke', '+250788666662'),

-- Jibu Gas branches - Company ID 7
(7, 'Jibu Gas Kigali', 'Gasabo', 'Remera', 'KG 147 St, Kigali', '+250788777771'),
(7, 'Jibu Gas Nyanza', 'Nyanza', 'Nyanza', 'Main Street, Nyanza', '+250788777772');

-- Insert sample admin user (for testing)
INSERT INTO users (full_name, phone, email, role, password_hash) VALUES
('Platform Admin', '+250788000000', 'admin@swap.rw', 'platform_admin', '$2y$10$example_hash_here');

