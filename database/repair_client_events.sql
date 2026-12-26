-- Select the billing database in phpMyAdmin before importing.
CREATE TABLE IF NOT EXISTS client_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    customer_id BIGINT UNSIGNED NOT NULL,
    kind VARCHAR(16) NOT NULL,
    policy VARCHAR(32) NOT NULL,
    actor VARCHAR(255) NULL,
    ip VARCHAR(45) NULL,
    message TEXT NOT NULL,
    mac VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL,
    INDEX client_events_customer_id_kind_id_index (customer_id, kind, id),
    CONSTRAINT client_events_customer_id_foreign FOREIGN KEY (customer_id)
        REFERENCES customers (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
