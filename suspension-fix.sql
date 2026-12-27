USE minjuisp;

SET @ddl = IF(EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'customers'
      AND column_name = 'suspended_at'
), 'SELECT 1', 'ALTER TABLE customers ADD COLUMN suspended_at DATETIME NULL');
PREPARE repair FROM @ddl;
EXECUTE repair;
DEALLOCATE PREPARE repair;

SET @ddl = IF(EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'customers'
      AND column_name = 'status_before_suspension'
), 'SELECT 1', 'ALTER TABLE customers ADD COLUMN status_before_suspension VARCHAR(30) NULL');
PREPARE repair FROM @ddl;
EXECUTE repair;
DEALLOCATE PREPARE repair;

SHOW COLUMNS FROM customers WHERE Field IN ('suspended_at', 'status_before_suspension');
