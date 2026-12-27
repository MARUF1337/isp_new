USE minjuisp;

SET @ddl = IF(EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'invoices' AND column_name = 'service_expires_at'
), 'SELECT 1', 'ALTER TABLE invoices ADD COLUMN service_expires_at DATETIME NULL');
PREPARE repair FROM @ddl;
EXECUTE repair;
DEALLOCATE PREPARE repair;

SET @ddl = IF(EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'customers' AND column_name = 'pop_user_id'
), 'SELECT 1', 'ALTER TABLE customers ADD COLUMN pop_user_id BIGINT UNSIGNED NULL, ADD INDEX customers_pop_user_id_index (pop_user_id)');
PREPARE repair FROM @ddl;
EXECUTE repair;
DEALLOCATE PREPARE repair;

SET @ddl = IF(EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'customers' AND column_name = 'is_vip'
), 'SELECT 1', 'ALTER TABLE customers ADD COLUMN is_vip TINYINT(1) NOT NULL DEFAULT 0');
PREPARE repair FROM @ddl;
EXECUTE repair;
DEALLOCATE PREPARE repair;

SET @ddl = IF(EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'payments' AND column_name = 'pop_debit'
), 'SELECT 1', 'ALTER TABLE payments ADD COLUMN pop_debit DECIMAL(12,2) NULL');
PREPARE repair FROM @ddl;
EXECUTE repair;
DEALLOCATE PREPARE repair;

CREATE TABLE IF NOT EXISTS report_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kind VARCHAR(255) NOT NULL,
    user_id BIGINT UNSIGNED NULL,
    ip VARCHAR(255) NULL,
    description TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL,
    INDEX report_events_created_at_index (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SELECT DISTINCT pop_user_id FROM customers
WHERE pop_user_id IS NOT NULL AND deleted_at IS NULL LIMIT 1;
SHOW COLUMNS FROM customers LIKE 'pop_user_id';
