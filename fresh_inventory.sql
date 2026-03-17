-- Fresh Inventory Database
-- Created for: Rubal Paudyal | DMU Computer Science Project

CREATE DATABASE IF NOT EXISTS fresh_inventory;
USE fresh_inventory;

-- Categories Table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products Table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    category_id INT,
    sku VARCHAR(100) UNIQUE,
    description TEXT,
    image VARCHAR(255),
    quantity INT DEFAULT 0,
    unit VARCHAR(50) DEFAULT 'pcs',
    price DECIMAL(10,2) DEFAULT 0.00,
    cost_price DECIMAL(10,2) DEFAULT 0.00,
    manufacture_date DATE,
    expiry_date DATE,
    alert_days INT DEFAULT 7,
    supplier VARCHAR(200),
    barcode VARCHAR(100),
    status ENUM('active','inactive','expired','near_expiry') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Inventory Logs Table
CREATE TABLE IF NOT EXISTS inventory_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    action ENUM('add','remove','adjust','expired','sold') NOT NULL,
    quantity_change INT NOT NULL,
    quantity_before INT,
    quantity_after INT,
    notes TEXT,
    logged_by VARCHAR(100) DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Alerts Table
CREATE TABLE IF NOT EXISTS alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    alert_type ENUM('expired','near_expiry','low_stock','out_of_stock') NOT NULL,
    message TEXT,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Users Table (basic auth)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(200),
    role ENUM('admin','staff') DEFAULT 'staff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default admin user (password: admin123)
INSERT INTO users (username, password, full_name, role) VALUES
('admin', 'admin123', 'Administrator', 'admin');

-- Insert sample categories
INSERT INTO categories (name, description) VALUES
('Dairy', 'Milk, cheese, yogurt and dairy products'),
('Bakery', 'Bread, pastries, and baked goods'),
('Fruits & Vegetables', 'Fresh produce'),
('Meat & Poultry', 'Fresh and frozen meats'),
('Beverages', 'Juices, drinks, and bottled beverages'),
('Frozen Foods', 'Frozen meals and ingredients'),
('Canned Goods', 'Tinned and preserved foods'),
('Snacks', 'Chips, biscuits, and snack foods');

-- Insert sample products
INSERT INTO products (name, category_id, sku, quantity, unit, price, cost_price, manufacture_date, expiry_date, alert_days, supplier, status) VALUES
('Full Cream Milk 1L', 1, 'DAI001', 50, 'bottles', 1.20, 0.80, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), 3, 'Green Valley Dairy', 'active'),
('Cheddar Cheese 500g', 1, 'DAI002', 30, 'packs', 3.50, 2.20, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 7, 'Green Valley Dairy', 'active'),
('White Bread Loaf', 2, 'BAK001', 20, 'loaves', 1.50, 0.90, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 5 DAY), 2, 'Golden Bakery', 'active'),
('Strawberry Yogurt 400g', 1, 'DAI003', 15, 'cups', 0.99, 0.60, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 14 DAY), 5, 'Green Valley Dairy', 'active'),
('Banana Bunch', 3, 'FV001', 40, 'bunches', 0.80, 0.40, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 4 DAY), 2, 'Fresh Farm Co.', 'near_expiry'),
('Chicken Breast 1kg', 4, 'MEA001', 25, 'packs', 5.99, 4.20, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 3 DAY), 2, 'Prime Meats Ltd', 'near_expiry'),
('Orange Juice 1L', 5, 'BEV001', 60, 'cartons', 2.49, 1.50, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 21 DAY), 7, 'Sunny Beverages', 'active'),
('Frozen Peas 1kg', 6, 'FRZ001', 35, 'bags', 1.99, 1.20, DATE_SUB(CURDATE(), INTERVAL 60 DAY), DATE_ADD(CURDATE(), INTERVAL 180 DAY), 30, 'CoolFrost Frozen', 'active'),
('Tomatoes 500g', 3, 'FV002', 0, 'packs', 1.10, 0.70, DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_SUB(CURDATE(), INTERVAL 1 DAY), 2, 'Fresh Farm Co.', 'expired'),
('Butter 250g', 1, 'DAI004', 5, 'packs', 2.20, 1.60, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 45 DAY), 10, 'Green Valley Dairy', 'active');
