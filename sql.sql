-- -- 1. Database Setup
-- CREATE DATABASE IF NOT EXISTS organic_garden_db;
-- USE organic_garden_db;

-- -- 2. User Tables
-- CREATE TABLE admins (
--     id INT PRIMARY KEY AUTO_INCREMENT,
--     full_name VARCHAR(100) NOT NULL,
--     email VARCHAR(100) UNIQUE NOT NULL,
--     password VARCHAR(255) NOT NULL,
--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--     INDEX idx_admin_email (email)
-- ) ENGINE=InnoDB;

-- CREATE TABLE farmers (
--     id INT PRIMARY KEY AUTO_INCREMENT,
--     full_name VARCHAR(100) NOT NULL,
--     email VARCHAR(100) UNIQUE NOT NULL,
--     phone VARCHAR(15) UNIQUE NOT NULL,
--     password VARCHAR(255) NOT NULL,
--     otp_code VARCHAR(6),
--     is_verified TINYINT(1) DEFAULT 0,
--     status ENUM('active', 'blocked') DEFAULT 'active',
--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--     INDEX idx_farmer_auth (email, status),
--     INDEX idx_farmer_phone (phone)
-- ) ENGINE=InnoDB;

-- CREATE TABLE stores (
--     id INT PRIMARY KEY AUTO_INCREMENT,
--     full_name VARCHAR(100) NOT NULL,
--     email VARCHAR(100) UNIQUE NOT NULL,
--     phone VARCHAR(15) UNIQUE NOT NULL,
--     password VARCHAR(255) NOT NULL,
--     otp_code VARCHAR(6),
--     is_verified TINYINT(1) DEFAULT 0,
--     status ENUM('active', 'blocked') DEFAULT 'active',
--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--     INDEX idx_store_auth (email, status)
-- ) ENGINE=InnoDB;

-- -- 3. Product Management
-- CREATE TABLE categories (
--     id INT PRIMARY KEY AUTO_INCREMENT,
--     category_name VARCHAR(100) NOT NULL UNIQUE
-- ) ENGINE=InnoDB;

-- -- Pre-seed categories
-- INSERT IGNORE INTO categories (category_name) VALUES 
-- ('Seeds'), ('Tools'), ('Fertilizers'), ('Soil');

-- CREATE TABLE products (
--     id INT PRIMARY KEY AUTO_INCREMENT,
--     store_id INT NOT NULL,
--     category_id INT NOT NULL,
--     product_name VARCHAR(255) NOT NULL,
--     description TEXT,
--     price DECIMAL(10, 2) NOT NULL CHECK (price >= 0),
--     stock_quantity DECIMAL(10,2) NOT NULL DEFAULT 0.00 CHECK (stock_quantity >= 0),
--     season ENUM('Summer', 'Winter', 'Monsoon', 'All') DEFAULT 'All',
--     image_url VARCHAR(255),
--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--     FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE,
--     FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
--     INDEX idx_store_products (store_id, stock_quantity), -- Speeds up inventory management
--     FULLTEXT idx_search_products (product_name)          -- Fast search for store items
-- ) ENGINE=InnoDB;

-- -- 4. Transactions: Store Sales
-- CREATE TABLE purchases (
--     id INT PRIMARY KEY AUTO_INCREMENT,
--     farmer_id INT NOT NULL,
--     store_id INT NOT NULL,
--     total_price DECIMAL(12,2) NOT NULL CHECK (total_price >= 0),
--     transaction_id VARCHAR(100) DEFAULT NULL,
--     status ENUM('Pending', 'Paid', 'Processing', 'Shipped', 'Delivered', 'Cancelled') DEFAULT 'Pending',
--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--     FOREIGN KEY (farmer_id) REFERENCES farmers(id) ON DELETE CASCADE,
--     FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE,
--     INDEX idx_purchase_lookup (farmer_id, status),
--     INDEX idx_store_sales (store_id, created_at)
-- ) ENGINE=InnoDB;

-- CREATE TABLE purchase_items (
--     id INT PRIMARY KEY AUTO_INCREMENT,
--     purchase_id INT NOT NULL,
--     product_id INT NOT NULL,
--     quantity DECIMAL(10,2) NOT NULL CHECK (quantity > 0),
--     price_at_purchase DECIMAL(10,2) NOT NULL,
--     FOREIGN KEY (purchase_id) REFERENCES purchases(id) ON DELETE CASCADE,
--     FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
-- ) ENGINE=InnoDB;

-- -- 5. Transactions: Harvest Requests
-- CREATE TABLE sell_requests (
--     id INT PRIMARY KEY AUTO_INCREMENT,
--     farmer_id INT NOT NULL,
--     store_id INT NOT NULL,
--     vegetable_name VARCHAR(255) NOT NULL,
--     quantity DECIMAL(10,2) NOT NULL CHECK (quantity > 0), 
--     price_per_kg DECIMAL(10,2) CHECK (price_per_kg >= 0),
--     price_expected DECIMAL(12,2) CHECK (price_expected >= 0), 
--     status ENUM('Pending', 'Accepted', 'Rejected') DEFAULT 'Pending',
--     reject_reason TEXT DEFAULT NULL,
--     pickup_date DATE DEFAULT NULL,
--     payment_method VARCHAR(50) DEFAULT NULL,
--     message TEXT,
--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--     updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
--     FOREIGN KEY (farmer_id) REFERENCES farmers(id) ON DELETE CASCADE,
--     FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE,
--     INDEX idx_sell_status (status),
--     INDEX idx_farmer_requests (farmer_id, created_at),
--     FULLTEXT idx_search_veg (vegetable_name)
-- ) ENGINE=InnoDB;

-- -- 6. Farming Records & System
-- CREATE TABLE production_records (
--     id INT PRIMARY KEY AUTO_INCREMENT,
--     farmer_id INT NOT NULL,
--     vegetable_name VARCHAR(100) NOT NULL,
--     total_produced DECIMAL(10,2) NOT NULL CHECK (total_produced >= 0),
--     self_consumed DECIMAL(10,2) NOT NULL DEFAULT 0 CHECK (self_consumed >= 0),
--     surplus_quantity DECIMAL(10,2) AS (total_produced - self_consumed) STORED,
--     record_date DATE DEFAULT (CURRENT_DATE),
--     FOREIGN KEY (farmer_id) REFERENCES farmers(id) ON DELETE CASCADE,
--     INDEX idx_farmer_production (farmer_id, vegetable_name),
--     INDEX idx_record_date (record_date)
-- ) ENGINE=InnoDB;

-- CREATE TABLE notifications (
--     id INT PRIMARY KEY AUTO_INCREMENT,
--     user_id INT NOT NULL,
--     user_role ENUM('farmer', 'store', 'admin') NOT NULL,
--     message TEXT NOT NULL,
--     is_read TINYINT DEFAULT 0,
--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--     INDEX idx_user_notif (user_id, user_role, is_read) -- Speeds up notification counting
-- ) ENGINE=InnoDB;

-- CREATE TABLE reports (
--     id INT PRIMARY KEY AUTO_INCREMENT,
--     reporter_id INT NOT NULL,
--     target_id INT NOT NULL,
--     reporter_role ENUM('store', 'farmer') NOT NULL,
--     reason TEXT NOT NULL,
--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
--     INDEX idx_report_lookup (target_id)
-- ) ENGINE=InnoDB;

-- ALTER TABLE farmers ADD COLUMN wallet_balance DECIMAL(10,2) DEFAULT 0.00;

-- ALTER TABLE stores ADD COLUMN wallet_balance DECIMAL(10,2) DEFAULT 0.00;

-- CREATE TABLE wallet_transactions (
--     id INT AUTO_INCREMENT PRIMARY KEY,
--     farmer_id INT NOT NULL,
--     amount DECIMAL(10,2) NOT NULL,
--     transaction_type ENUM('deposit', 'spent', 'refund') NOT NULL,
--     description TEXT,
--     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
-- );

-- -- 1. Allow farmer_id to be NULL (so store-only transactions can exist)
-- ALTER TABLE wallet_transactions MODIFY farmer_id INT NULL;

-- -- 2. Add the store_id column
-- ALTER TABLE wallet_transactions ADD COLUMN store_id INT NULL AFTER farmer_id;

-- -- 3. Add a foreign key to keep data clean
-- ALTER TABLE wallet_transactions 
-- ADD CONSTRAINT fk_wallet_store FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE;







-- 1. Database Setup
CREATE DATABASE IF NOT EXISTS organic_garden_db;
USE organic_garden_db;

-- 2. User Tables (Optimized with specific Foreign Key constraints)
CREATE TABLE admins (
    id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin_email (email)
) ENGINE=InnoDB;

CREATE TABLE farmers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(15) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    otp_code VARCHAR(6),
    is_verified TINYINT(1) DEFAULT 0,
    status ENUM('active', 'blocked') DEFAULT 'active',
    wallet_balance DECIMAL(12, 2) DEFAULT 0.00, -- Increased precision for large balances
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_farmer_auth (email, status),
    INDEX idx_farmer_phone (phone)
) ENGINE=InnoDB;

CREATE TABLE stores (
    id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(15) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    otp_code VARCHAR(6),
    is_verified TINYINT(1) DEFAULT 0,
    status ENUM('active', 'blocked') DEFAULT 'active',
    wallet_balance DECIMAL(12, 2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_store_auth (email, status)
) ENGINE=InnoDB;

-- 3. Product Management
CREATE TABLE categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    category_name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

INSERT IGNORE INTO categories (category_name) VALUES 
('Seeds'), ('Tools'), ('Fertilizers'), ('Soil');

CREATE TABLE products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    store_id INT NOT NULL,
    category_id INT NOT NULL,
    product_name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0),
    stock_quantity DECIMAL(10,2) NOT NULL DEFAULT 0.00 CHECK (stock_quantity >= 0),
    season ENUM('Summer', 'Winter', 'Monsoon', 'All') DEFAULT 'All',
    image_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_product_store FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE,
    CONSTRAINT fk_product_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    INDEX idx_inventory (store_id, category_id, stock_quantity),
    FULLTEXT idx_search_products (product_name)
) ENGINE=InnoDB;

-- 4. Transactions: Store Sales
CREATE TABLE purchases (
    id INT PRIMARY KEY AUTO_INCREMENT,
    farmer_id INT NOT NULL,
    store_id INT NOT NULL,
    total_price DECIMAL(12,2) NOT NULL CHECK (total_price >= 0),
    transaction_id VARCHAR(100) DEFAULT NULL,
    status ENUM('Pending', 'Paid', 'Processing', 'Shipped', 'Delivered', 'Cancelled') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_purchase_farmer FOREIGN KEY (farmer_id) REFERENCES farmers(id) ON DELETE CASCADE,
    CONSTRAINT fk_purchase_store FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE,
    INDEX idx_purchase_history (farmer_id, created_at),
    INDEX idx_store_orders (store_id, status)
) ENGINE=InnoDB;

CREATE TABLE purchase_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    purchase_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity DECIMAL(10,2) NOT NULL CHECK (quantity > 0),
    price_at_purchase DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_items_purchase FOREIGN KEY (purchase_id) REFERENCES purchases(id) ON DELETE CASCADE,
    CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. Transactions: Harvest Requests
CREATE TABLE sell_requests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    farmer_id INT NOT NULL,
    store_id INT NOT NULL,
    vegetable_name VARCHAR(255) NOT NULL,
    quantity DECIMAL(10,2) NOT NULL CHECK (quantity > 0), 
    price_per_kg DECIMAL(10,2) CHECK (price_per_kg >= 0),
    price_expected DECIMAL(12,2) CHECK (price_expected >= 0), 
    status ENUM('Pending', 'Accepted', 'Rejected') DEFAULT 'Pending',
    reject_reason TEXT DEFAULT NULL,
    pickup_date DATE DEFAULT NULL,
    payment_method VARCHAR(50) DEFAULT NULL,
    message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_sell_farmer FOREIGN KEY (farmer_id) REFERENCES farmers(id) ON DELETE CASCADE,
    CONSTRAINT fk_sell_store FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE,
    INDEX idx_sell_flow (store_id, status),
    FULLTEXT idx_search_veg (vegetable_name)
) ENGINE=InnoDB;

-- 6. Farming Records & Records
CREATE TABLE production_records (
    id INT PRIMARY KEY AUTO_INCREMENT,
    farmer_id INT NOT NULL,
    vegetable_name VARCHAR(100) NOT NULL,
    total_produced DECIMAL(10,2) NOT NULL CHECK (total_produced >= 0),
    self_consumed DECIMAL(10,2) NOT NULL DEFAULT 0 CHECK (self_consumed >= 0),
    surplus_quantity DECIMAL(10,2) AS (total_produced - self_consumed) STORED,
    record_date DATE DEFAULT (CURRENT_DATE),
    CONSTRAINT fk_record_farmer FOREIGN KEY (farmer_id) REFERENCES farmers(id) ON DELETE CASCADE,
    INDEX idx_prod_search (farmer_id, vegetable_name, record_date)
) ENGINE=InnoDB;

CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    user_role ENUM('farmer', 'store', 'admin') NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_unread_notifs (user_id, user_role, is_read)
) ENGINE=InnoDB;

-- 7. Wallet Transactions (Consolidated)
CREATE TABLE wallet_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    farmer_id INT NULL,
    store_id INT NULL,
    amount DECIMAL(12,2) NOT NULL,
    transaction_type ENUM('deposit', 'spent', 'refund') NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_wallet_farmer FOREIGN KEY (farmer_id) REFERENCES farmers(id) ON DELETE CASCADE,
    CONSTRAINT fk_wallet_store FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE,
    -- Ensure a transaction belongs to at least one entity
    CONSTRAINT chk_owner CHECK (farmer_id IS NOT NULL OR store_id IS NOT NULL)
) ENGINE=InnoDB;