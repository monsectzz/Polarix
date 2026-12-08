CREATE DATABASE IF NOT EXISTS polarix CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE polarix;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('employee','manager') NOT NULL DEFAULT 'employee',
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    category VARCHAR(80) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    minimum_stock INT UNSIGNED NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT chk_products_price CHECK (price >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sales (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    sale_date DATE NOT NULL DEFAULT (CURRENT_DATE),
    sale_time TIME NOT NULL DEFAULT (CURRENT_TIME),
    total DECIMAL(10,2) NOT NULL,
    payment_received DECIMAL(10,2) NOT NULL,
    change_amount DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_sales_user FOREIGN KEY (user_id) REFERENCES users(id),
    CONSTRAINT chk_sales_total CHECK (total >= 0),
    CONSTRAINT chk_sales_payment CHECK (payment_received >= total),
    CONSTRAINT chk_sales_change CHECK (change_amount >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sale_details (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sale_id BIGINT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_details_sale FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
    CONSTRAINT fk_details_product FOREIGN KEY (product_id) REFERENCES products(id),
    CONSTRAINT chk_details_quantity CHECK (quantity > 0),
    CONSTRAINT chk_details_price CHECK (unit_price >= 0),
    CONSTRAINT chk_details_subtotal CHECK (subtotal >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS inventory (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL UNIQUE,
    updated_at DATE NOT NULL,
    CONSTRAINT fk_inventory_product FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS suppliers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    phone VARCHAR(25) NOT NULL,
    email VARCHAR(150) NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS supplier_requests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    supplier_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    request_date DATE NOT NULL,
    status ENUM('pending','received','cancelled') NOT NULL DEFAULT 'pending',
    quantity INT UNSIGNED NOT NULL,
    observations TEXT NULL,
    CONSTRAINT fk_requests_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id),
    CONSTRAINT fk_requests_product FOREIGN KEY (product_id) REFERENCES products(id),
    CONSTRAINT chk_requests_quantity CHECK (quantity > 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_entries (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    received_at DATE NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    observations TEXT NULL,
    CONSTRAINT fk_entries_request FOREIGN KEY (request_id) REFERENCES supplier_requests(id),
    CONSTRAINT fk_entries_product FOREIGN KEY (product_id) REFERENCES products(id),
    CONSTRAINT chk_entries_quantity CHECK (quantity > 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customers_attended (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sale_id BIGINT UNSIGNED NOT NULL UNIQUE,
    attended_at DATE NOT NULL,
    CONSTRAINT fk_customers_sale FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cash_closings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    closing_date DATE NOT NULL,
    sales_count INT UNSIGNED NOT NULL DEFAULT 0,
    sales_total DECIMAL(10,2) NOT NULL DEFAULT 0,
    cash_counted DECIMAL(10,2) NOT NULL DEFAULT 0,
    difference DECIMAL(10,2) NOT NULL DEFAULT 0,
    observations TEXT NULL,
    CONSTRAINT fk_cash_closings_user FOREIGN KEY (user_id) REFERENCES users(id),
    CONSTRAINT uq_cash_closings_date UNIQUE (closing_date),
    CONSTRAINT chk_cash_sales_total CHECK (sales_total >= 0),
    CONSTRAINT chk_cash_counted CHECK (cash_counted >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cash_closing_sales (
    closing_id INT UNSIGNED NOT NULL,
    sale_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (closing_id, sale_id),
    CONSTRAINT uq_cash_closing_sales_sale UNIQUE (sale_id),
    CONSTRAINT fk_cash_closing_sales_closing FOREIGN KEY (closing_id) REFERENCES cash_closings(id) ON DELETE CASCADE,
    CONSTRAINT fk_cash_closing_sales_sale FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE INDEX idx_sales_date ON sales (sale_date);
CREATE INDEX idx_requests_status ON supplier_requests (status);
CREATE INDEX idx_entries_date ON product_entries (received_at);
CREATE INDEX idx_customers_attended_date ON customers_attended (attended_at);
CREATE INDEX idx_cash_closings_date ON cash_closings (closing_date);
