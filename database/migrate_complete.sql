USE polarix;

ALTER TABLE products ADD COLUMN category VARCHAR(80) NOT NULL DEFAULT 'Uncategorized' AFTER name;
ALTER TABLE sales ADD COLUMN sale_date DATE NOT NULL DEFAULT (CURRENT_DATE) AFTER user_id;
ALTER TABLE sales ADD COLUMN sale_time TIME NOT NULL DEFAULT (CURRENT_TIME) AFTER sale_date;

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
    CONSTRAINT fk_requests_product FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_entries (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    received_at DATE NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    observations TEXT NULL,
    CONSTRAINT fk_entries_request FOREIGN KEY (request_id) REFERENCES supplier_requests(id),
    CONSTRAINT fk_entries_product FOREIGN KEY (product_id) REFERENCES products(id)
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
    sales_total DECIMAL(10,2) NOT NULL DEFAULT 0,
    cash_counted DECIMAL(10,2) NOT NULL DEFAULT 0,
    difference DECIMAL(10,2) NOT NULL DEFAULT 0,
    observations TEXT NULL,
    CONSTRAINT fk_cash_closings_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;
