USE polarix;

ALTER TABLE cash_closings
    ADD COLUMN sales_count INT UNSIGNED NOT NULL DEFAULT 0 AFTER closing_date,
    ADD CONSTRAINT uq_cash_closings_date UNIQUE (closing_date);

CREATE TABLE IF NOT EXISTS cash_closing_sales (
    closing_id INT UNSIGNED NOT NULL,
    sale_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (closing_id, sale_id),
    CONSTRAINT uq_cash_closing_sales_sale UNIQUE (sale_id),
    CONSTRAINT fk_cash_closing_sales_closing FOREIGN KEY (closing_id) REFERENCES cash_closings(id) ON DELETE CASCADE,
    CONSTRAINT fk_cash_closing_sales_sale FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE
) ENGINE=InnoDB;

UPDATE cash_closings c
SET c.sales_count = (SELECT COUNT(*) FROM sales s WHERE s.sale_date = c.closing_date)
WHERE c.sales_count = 0;
