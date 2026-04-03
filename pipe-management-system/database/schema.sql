-- ============================================
-- PIPE MANAGEMENT SYSTEM - DATABASE SCHEMA
-- MySQL 8.0+ Compatible
-- ============================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- ============================================
-- CREATE DATABASE
-- ============================================
CREATE DATABASE IF NOT EXISTS `pipe_management` 
DEFAULT CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE `pipe_management`;

-- ============================================
-- TABLE: users
-- Authentication and role management
-- ============================================
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `role` ENUM('admin', 'engineer', 'viewer') NOT NULL DEFAULT 'viewer',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  INDEX `idx_username` (`username`),
  INDEX `idx_email` (`email`),
  INDEX `idx_role` (`role`),
  INDEX `idx_is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: engineers
-- Extended engineer profile information
-- ============================================
CREATE TABLE `engineers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `employee_code` VARCHAR(20) NOT NULL UNIQUE,
  `phone` VARCHAR(20) NULL,
  `address` TEXT NULL,
  `specialization` VARCHAR(100) NULL,
  `hire_date` DATE NULL,
  `is_available` TINYINT(1) NOT NULL DEFAULT 1,
  `current_assignment_id` INT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_employee_code` (`employee_code`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_is_available` (`is_available`),
  CONSTRAINT `fk_engineers_user` 
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) 
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: vendors
-- Pipe and fitting suppliers
-- ============================================
CREATE TABLE `vendors` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `contact_person` VARCHAR(100) NULL,
  `email` VARCHAR(100) NULL,
  `phone` VARCHAR(20) NULL,
  `address` TEXT NULL,
  `gst_number` VARCHAR(20) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  INDEX `idx_name` (`name`),
  INDEX `idx_is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: inventory_items
-- Pipe inventory tracking
-- ============================================
CREATE TABLE `inventory_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `item_code` VARCHAR(50) NOT NULL UNIQUE,
  `item_type` ENUM('pipe', 'fitting', 'valve', 'flange', 'elbow', 'tee', 'reducer', 'other') NOT NULL,
  `material` VARCHAR(50) NOT NULL COMMENT 'e.g., SS304, CS, PVC',
  `diameter_mm` DECIMAL(10,2) NOT NULL,
  `thickness_mm` DECIMAL(10,2) NULL,
  `length_m` DECIMAL(10,2) NULL COMMENT 'For pipes only',
  `schedule` VARCHAR(20) NULL COMMENT 'e.g., SCH40, SCH80',
  `quantity` INT NOT NULL DEFAULT 0,
  `unit` VARCHAR(20) NOT NULL DEFAULT 'pieces',
  `min_stock_level` INT NOT NULL DEFAULT 10,
  `vendor_id` INT UNSIGNED NULL,
  `rate_per_unit` DECIMAL(12,2) NULL,
  `location` VARCHAR(100) NULL COMMENT 'Storage location',
  `remarks` TEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_item_code` (`item_code`),
  KEY `idx_item_type` (`item_type`),
  KEY `idx_material` (`material`),
  KEY `idx_quantity` (`quantity`),
  KEY `idx_vendor_id` (`vendor_id`),
  KEY `idx_is_active` (`is_active`),
  CONSTRAINT `fk_inventory_vendor` 
    FOREIGN KEY (`vendor_id`) REFERENCES `vendors`(`id`) 
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: purchases
-- Purchase records for inventory
-- ============================================
CREATE TABLE `purchases` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `purchase_order_no` VARCHAR(50) NOT NULL UNIQUE,
  `vendor_id` INT UNSIGNED NOT NULL,
  `purchase_date` DATE NOT NULL,
  `total_amount` DECIMAL(14,2) NOT NULL DEFAULT 0,
  `gst_amount` DECIMAL(14,2) NULL,
  `grand_total` DECIMAL(14,2) NOT NULL,
  `payment_status` ENUM('pending', 'partial', 'paid') NOT NULL DEFAULT 'pending',
  `invoice_number` VARCHAR(50) NULL,
  `invoice_path` VARCHAR(255) NULL,
  `remarks` TEXT NULL,
  `created_by` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_po_no` (`purchase_order_no`),
  KEY `idx_vendor_id` (`vendor_id`),
  KEY `idx_purchase_date` (`purchase_date`),
  KEY `idx_created_by` (`created_by`),
  CONSTRAINT `fk_purchases_vendor` 
    FOREIGN KEY (`vendor_id`) REFERENCES `vendors`(`id`) 
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_purchases_user` 
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) 
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: purchase_items
-- Items in each purchase order
-- ============================================
CREATE TABLE `purchase_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `purchase_id` INT UNSIGNED NOT NULL,
  `inventory_item_id` INT UNSIGNED NOT NULL,
  `quantity` INT NOT NULL,
  `rate_per_unit` DECIMAL(12,2) NOT NULL,
  `total_amount` DECIMAL(14,2) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  KEY `idx_purchase_id` (`purchase_id`),
  KEY `idx_inventory_item_id` (`inventory_item_id`),
  CONSTRAINT `fk_purchase_items_purchase` 
    FOREIGN KEY (`purchase_id`) REFERENCES `purchases`(`id`) 
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_purchase_items_inventory` 
    FOREIGN KEY (`inventory_item_id`) REFERENCES `inventory_items`(`id`) 
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: assignments
-- Pipe assignments to engineers
-- ============================================
CREATE TABLE `assignments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `assignment_no` VARCHAR(50) NOT NULL UNIQUE,
  `engineer_id` INT UNSIGNED NOT NULL,
  `project_name` VARCHAR(100) NOT NULL,
  `site_location` VARCHAR(200) NULL,
  `latitude` DECIMAL(10,8) NULL,
  `longitude` DECIMAL(11,8) NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NULL,
  `status` ENUM('pending', 'active', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
  `assigned_by` INT UNSIGNED NOT NULL,
  `remarks` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_assignment_no` (`assignment_no`),
  KEY `idx_engineer_id` (`engineer_id`),
  KEY `idx_status` (`status`),
  KEY `idx_assigned_by` (`assigned_by`),
  KEY `idx_start_date` (`start_date`),
  CONSTRAINT `fk_assignments_engineer` 
    FOREIGN KEY (`engineer_id`) REFERENCES `engineers`(`id`) 
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_assignments_user` 
    FOREIGN KEY (`assigned_by`) REFERENCES `users`(`id`) 
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: assignment_items
-- Items assigned in each assignment
-- ============================================
CREATE TABLE `assignment_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `assignment_id` INT UNSIGNED NOT NULL,
  `inventory_item_id` INT UNSIGNED NOT NULL,
  `quantity_issued` INT NOT NULL,
  `quantity_returned` INT NOT NULL DEFAULT 0,
  `quantity_used` INT NOT NULL DEFAULT 0,
  `issued_date` DATE NOT NULL,
  `return_date` DATE NULL,
  `remarks` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  KEY `idx_assignment_id` (`assignment_id`),
  KEY `idx_inventory_item_id` (`inventory_item_id`),
  CONSTRAINT `fk_assignment_items_assignment` 
    FOREIGN KEY (`assignment_id`) REFERENCES `assignments`(`id`) 
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_assignment_items_inventory` 
    FOREIGN KEY (`inventory_item_id`) REFERENCES `inventory_items`(`id`) 
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: dprs (Daily Progress Reports)
-- Main DPR header table
-- ============================================
CREATE TABLE `dprs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `dpr_no` VARCHAR(50) NOT NULL UNIQUE,
  `engineer_id` INT UNSIGNED NOT NULL,
  `assignment_id` INT UNSIGNED NULL,
  `report_date` DATE NOT NULL,
  `shift` ENUM('morning', 'afternoon', 'night', 'general') NOT NULL DEFAULT 'general',
  `start_time` TIME NULL,
  `end_time` TIME NULL,
  `work_description` TEXT NOT NULL,
  `latitude` DECIMAL(10,8) NULL,
  `longitude` DECIMAL(11,8) NULL,
  `weather_condition` VARCHAR(50) NULL,
  `manpower_count` INT NULL DEFAULT 0,
  `equipment_used` TEXT NULL,
  `safety_incidents` TEXT NULL,
  `status` ENUM('draft', 'submitted', 'approved', 'rejected') NOT NULL DEFAULT 'draft',
  `submitted_at` DATETIME NULL,
  `approved_by` INT UNSIGNED NULL,
  `approved_at` DATETIME NULL,
  `rejected_by` INT UNSIGNED NULL,
  `rejected_at` DATETIME NULL,
  `rejection_reason` TEXT NULL,
  `remarks` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_dpr_no` (`dpr_no`),
  KEY `idx_engineer_id` (`engineer_id`),
  KEY `idx_assignment_id` (`assignment_id`),
  KEY `idx_report_date` (`report_date`),
  KEY `idx_status` (`status`),
  KEY `idx_approved_by` (`approved_by`),
  CONSTRAINT `fk_dprs_engineer` 
    FOREIGN KEY (`engineer_id`) REFERENCES `engineers`(`id`) 
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_dprs_assignment` 
    FOREIGN KEY (`assignment_id`) REFERENCES `assignments`(`id`) 
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_dprs_approved_by` 
    FOREIGN KEY (`approved_by`) REFERENCES `users`(`id`) 
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_dprs_rejected_by` 
    FOREIGN KEY (`rejected_by`) REFERENCES `users`(`id`) 
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: dpr_fittings
-- Fittings used in DPR (consumed materials)
-- ============================================
CREATE TABLE `dpr_fittings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `dpr_id` INT UNSIGNED NOT NULL,
  `inventory_item_id` INT UNSIGNED NOT NULL,
  `quantity_used` INT NOT NULL,
  `unit` VARCHAR(20) NOT NULL,
  `location_installed` VARCHAR(100) NULL,
  `remarks` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  KEY `idx_dpr_id` (`dpr_id`),
  KEY `idx_inventory_item_id` (`inventory_item_id`),
  CONSTRAINT `fk_dpr_fittings_dpr` 
    FOREIGN KEY (`dpr_id`) REFERENCES `dprs`(`id`) 
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_dpr_fittings_inventory` 
    FOREIGN KEY (`inventory_item_id`) REFERENCES `inventory_items`(`id`) 
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: dpr_custom_fields
-- Custom data fields for DPR flexibility
-- ============================================
CREATE TABLE `dpr_custom_fields` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `dpr_id` INT UNSIGNED NOT NULL,
  `field_name` VARCHAR(50) NOT NULL,
  `field_type` ENUM('text', 'number', 'date', 'select', 'textarea') NOT NULL,
  `field_value` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  KEY `idx_dpr_id` (`dpr_id`),
  KEY `idx_field_name` (`field_name`),
  CONSTRAINT `fk_dpr_custom_fields_dpr` 
    FOREIGN KEY (`dpr_id`) REFERENCES `dprs`(`id`) 
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: dpr_photos
-- Photos attached to DPRs
-- ============================================
CREATE TABLE `dpr_photos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `dpr_id` INT UNSIGNED NOT NULL,
  `photo_path` VARCHAR(255) NOT NULL,
  `photo_caption` VARCHAR(200) NULL,
  `file_size` INT NULL COMMENT 'File size in bytes',
  `mime_type` VARCHAR(50) NULL,
  `uploaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  KEY `idx_dpr_id` (`dpr_id`),
  CONSTRAINT `fk_dpr_photos_dpr` 
    FOREIGN KEY (`dpr_id`) REFERENCES `dprs`(`id`) 
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: targets
-- Daily/Weekly/Monthly targets for engineers
-- ============================================
CREATE TABLE `targets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `target_type` ENUM('daily', 'weekly', 'monthly', 'project') NOT NULL,
  `engineer_id` INT UNSIGNED NULL,
  `assignment_id` INT UNSIGNED NULL,
  `target_period_start` DATE NOT NULL,
  `target_period_end` DATE NOT NULL,
  `target_description` VARCHAR(255) NOT NULL,
  `target_quantity` INT NOT NULL,
  `target_unit` VARCHAR(20) NOT NULL,
  `achieved_quantity` INT NOT NULL DEFAULT 0,
  `achievement_percentage` DECIMAL(5,2) NOT NULL DEFAULT 0,
  `status` ENUM('pending', 'in_progress', 'achieved', 'missed') NOT NULL DEFAULT 'pending',
  `created_by` INT UNSIGNED NOT NULL,
  `remarks` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  KEY `idx_target_type` (`target_type`),
  KEY `idx_engineer_id` (`engineer_id`),
  KEY `idx_assignment_id` (`assignment_id`),
  KEY `idx_status` (`status`),
  KEY `idx_period` (`target_period_start`, `target_period_end`),
  CONSTRAINT `fk_targets_engineer` 
    FOREIGN KEY (`engineer_id`) REFERENCES `engineers`(`id`) 
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_targets_assignment` 
    FOREIGN KEY (`assignment_id`) REFERENCES `assignments`(`id`) 
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_targets_user` 
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) 
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: audit_logs
-- Track all system actions
-- ============================================
CREATE TABLE `audit_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `action` VARCHAR(100) NOT NULL,
  `table_name` VARCHAR(50) NULL,
  `record_id` INT UNSIGNED NULL,
  `old_values` JSON NULL,
  `new_values` JSON NULL,
  `ip_address` VARCHAR(45) NULL,
  `user_agent` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_action` (`action`),
  KEY `idx_table_name` (`table_name`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `fk_audit_logs_user` 
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) 
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: sessions
-- Store active user sessions
-- ============================================
CREATE TABLE `sessions` (
  `id` VARCHAR(128) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `user_agent` VARCHAR(255) NOT NULL,
  `payload` TEXT NOT NULL,
  `last_activity` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_last_activity` (`last_activity`),
  CONSTRAINT `fk_sessions_user` 
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) 
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- VIEWS FOR REPORTING
-- ============================================

-- View: Low Stock Items
CREATE OR REPLACE VIEW `view_low_stock_items` AS
SELECT 
  i.id,
  i.item_code,
  i.item_type,
  i.material,
  i.diameter_mm,
  i.quantity,
  i.min_stock_level,
  (i.min_stock_level - i.quantity) AS shortage,
  i.vendor_id,
  v.name AS vendor_name
FROM inventory_items i
LEFT JOIN vendors v ON i.vendor_id = v.id
WHERE i.quantity <= i.min_stock_level
  AND i.is_active = 1;

-- View: Engineer Performance Summary
CREATE OR REPLACE VIEW `view_engineer_performance` AS
SELECT 
  e.id AS engineer_id,
  u.full_name,
  u.email,
  e.employee_code,
  COUNT(DISTINCT d.id) AS total_dprs,
  SUM(CASE WHEN d.status = 'approved' THEN 1 ELSE 0 END) AS approved_dprs,
  COUNT(DISTINCT a.id) AS total_assignments,
  COUNT(DISTINCT CASE WHEN a.status = 'active' THEN a.id END) AS active_assignments
FROM engineers e
JOIN users u ON e.user_id = u.id
LEFT JOIN dprs d ON e.id = d.engineer_id
LEFT JOIN assignments a ON e.id = a.engineer_id
GROUP BY e.id, u.full_name, u.email, e.employee_code;

-- View: Monthly DPR Summary
CREATE OR REPLACE VIEW `view_monthly_dpr_summary` AS
SELECT 
  YEAR(d.report_date) AS year,
  MONTH(d.report_date) AS month,
  e.id AS engineer_id,
  u.full_name AS engineer_name,
  COUNT(d.id) AS dpr_count,
  SUM(CASE WHEN d.status = 'approved' THEN 1 ELSE 0 END) AS approved_count,
  SUM(CASE WHEN d.status = 'rejected' THEN 1 ELSE 0 END) AS rejected_count,
  AVG(TIMESTAMPDIFF(MINUTE, d.start_time, d.end_time)) / 60 AS avg_work_hours
FROM dprs d
JOIN engineers e ON d.engineer_id = e.id
JOIN users u ON e.user_id = u.id
GROUP BY YEAR(d.report_date), MONTH(d.report_date), e.id, u.full_name
ORDER BY year DESC, month DESC;

-- View: Inventory Movement Summary
CREATE OR REPLACE VIEW `view_inventory_movement` AS
SELECT 
  i.id AS item_id,
  i.item_code,
  i.item_type,
  i.material,
  i.quantity AS current_stock,
  COALESCE(SUM(pi.quantity), 0) AS total_purchased,
  COALESCE(SUM(ai.quantity_issued), 0) AS total_issued,
  COALESCE(SUM(df.quantity_used), 0) AS total_consumed
FROM inventory_items i
LEFT JOIN purchase_items pi ON i.id = pi.inventory_item_id
LEFT JOIN assignment_items ai ON i.id = ai.inventory_item_id
LEFT JOIN dpr_fittings df ON i.id = df.inventory_item_id
GROUP BY i.id, i.item_code, i.item_type, i.material, i.quantity;

-- ============================================
-- TRIGGERS
-- ============================================

-- Trigger: Update target achievement on DPR approval
DELIMITER $$
CREATE TRIGGER `trg_update_target_on_dpr_approval`
AFTER UPDATE ON `dprs`
FOR EACH ROW
BEGIN
  IF OLD.status != 'approved' AND NEW.status = 'approved' THEN
    -- Update related targets if any
    UPDATE targets t
    SET t.achieved_quantity = t.achieved_quantity + 1,
        t.achievement_percentage = (t.achieved_quantity + 1) * 100.0 / t.target_quantity,
        t.status = CASE 
          WHEN (t.achieved_quantity + 1) >= t.target_quantity THEN 'achieved'
          ELSE t.status
        END
    WHERE t.engineer_id = NEW.engineer_id
      AND t.target_period_start <= NEW.report_date
      AND t.target_period_end >= NEW.report_date;
  END IF;
END$$
DELIMITER ;

-- Trigger: Log audit on critical changes
DELIMITER $$
CREATE TRIGGER `trg_audit_dpr_changes`
AFTER UPDATE ON `dprs`
FOR EACH ROW
BEGIN
  IF OLD.status != NEW.status THEN
    INSERT INTO audit_logs (user_id, action, table_name, record_id, old_values, new_values, ip_address)
    VALUES (
      @current_user_id,
      CONCAT('UPDATE_', NEW.status),
      'dprs',
      NEW.id,
      JSON_OBJECT('status', OLD.status),
      JSON_OBJECT('status', NEW.status),
      @client_ip
    );
  END IF;
END$$
DELIMITER ;

-- ============================================
-- STORED PROCEDURES
-- ============================================

-- Procedure: Approve DPR and deduct stock
DELIMITER $$
CREATE PROCEDURE `sp_approve_dpr`(
  IN p_dpr_id INT UNSIGNED,
  IN p_approved_by INT UNSIGNED,
  OUT p_success BOOLEAN,
  OUT p_message VARCHAR(255)
)
BEGIN
  DECLARE v_status VARCHAR(20);
  DECLARE v_engineer_id INT UNSIGNED;
  
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    SET p_success = FALSE;
    SET p_message = 'Database error occurred';
  END;
  
  START TRANSACTION;
  
  -- Get current status
  SELECT status, engineer_id INTO v_status, v_engineer_id
  FROM dprs WHERE id = p_dpr_id
  FOR UPDATE;
  
  IF v_status != 'submitted' THEN
    SET p_success = FALSE;
    SET p_message = 'DPR can only be approved from submitted status';
    ROLLBACK;
  ELSE
    -- Update DPR status
    UPDATE dprs 
    SET status = 'approved',
        approved_by = p_approved_by,
        approved_at = NOW()
    WHERE id = p_dpr_id;
    
    -- Deduct stock for fittings used
    UPDATE inventory_items i
    INNER JOIN dpr_fittings df ON i.id = df.inventory_item_id
    SET i.quantity = i.quantity - df.quantity_used
    WHERE df.dpr_id = p_dpr_id;
    
    -- Create audit log
    SET @current_user_id = p_approved_by;
    INSERT INTO audit_logs (user_id, action, table_name, record_id, new_values)
    VALUES (p_approved_by, 'APPROVE_DPR', 'dprs', p_dpr_id, 
            JSON_OBJECT('status', 'approved', 'approved_by', p_approved_by));
    
    COMMIT;
    SET p_success = TRUE;
    SET p_message = 'DPR approved successfully and stock deducted';
  END IF;
END$$
DELIMITER ;

-- Procedure: Generate Monthly Report
DELIMITER $$
CREATE PROCEDURE `sp_generate_monthly_report`(
  IN p_year INT,
  IN p_month INT
)
BEGIN
  SELECT 
    e.id AS engineer_id,
    u.full_name AS engineer_name,
    e.employee_code,
    COUNT(DISTINCT d.id) AS total_dprs_submitted,
    SUM(CASE WHEN d.status = 'approved' THEN 1 ELSE 0 END) AS dprs_approved,
    SUM(CASE WHEN d.status = 'rejected' THEN 1 ELSE 0 END) AS dprs_rejected,
    SUM(COALESCE(df.quantity_used, 0)) AS total_fittings_used,
    GROUP_CONCAT(DISTINCT a.project_name SEPARATOR ', ') AS projects_worked
  FROM engineers e
  JOIN users u ON e.user_id = u.id
  LEFT JOIN dprs d ON e.id = d.engineer_id 
    AND YEAR(d.report_date) = p_year 
    AND MONTH(d.report_date) = p_month
  LEFT JOIN dpr_fittings df ON d.id = df.dpr_id
  LEFT JOIN assignments a ON d.assignment_id = a.id
  GROUP BY e.id, u.full_name, e.employee_code
  ORDER BY dprs_approved DESC;
END$$
DELIMITER ;

-- ============================================
-- SAMPLE DATA INSERTION
-- ============================================

-- Insert Admin User (password: admin123 - hashed with Argon2id)
-- Note: In production, generate proper hashes using PHP password_hash()
INSERT INTO `users` (`username`, `email`, `password_hash`, `full_name`, `role`, `is_active`) VALUES
('admin', 'admin@pipemanagement.com', '$argon2id$v=19$m=65536,t=4,p=1$YmFzZTY0aGFzaGVk$c29tZXJhbmRvbXNhbHQ', 'System Administrator', 'admin', 1),
('engineer1', 'john@pipemanagement.com', '$argon2id$v=19$m=65536,t=4,p=1$YmFzZTY0aGFzaGVk$c29tZXJhbmRvbXNhbHQ', 'John Smith', 'engineer', 1),
('engineer2', 'sarah@pipemanagement.com', '$argon2id$v=19$m=65536,t=4,p=1$YmFzZTY0aGFzaGVk$c29tZXJhbmRvbXNhbHQ', 'Sarah Johnson', 'engineer', 1),
('viewer1', 'viewer@pipemanagement.com', '$argon2id$v=19$m=65536,t=4,p=1$YmFzZTY0aGFzaGVk$c29tZXJhbmRvbXNhbHQ', 'Mike Wilson', 'viewer', 1);

-- Insert Engineers
INSERT INTO `engineers` (`user_id`, `employee_code`, `phone`, `address`, `specialization`, `hire_date`, `is_available`) VALUES
(2, 'ENG-001', '+1-555-0101', '123 Main St, Houston, TX', 'Pipeline Welding', '2022-01-15', 1),
(3, 'ENG-002', '+1-555-0102', '456 Oak Ave, Dallas, TX', 'Pipe Fitting', '2022-03-20', 1);

-- Insert Vendors
INSERT INTO `vendors` (`name`, `contact_person`, `email`, `phone`, `address`, `gst_number`, `is_active`) VALUES
('Steel Pipes Inc', 'Robert Brown', 'sales@steelpipes.com', '+1-555-0201', '789 Industrial Blvd', 'GST123456789', 1),
('Industrial Fittings Co', 'Lisa Green', 'orders@industrialfittings.com', '+1-555-0202', '321 Supply Chain Rd', 'GST987654321', 1),
('Premium Valves Ltd', 'David White', 'contact@premiumvalves.com', '+1-555-0203', '654 Valve Street', 'GST456789123', 1);

-- Insert Inventory Items
INSERT INTO `inventory_items` (`item_code`, `item_type`, `material`, `diameter_mm`, `thickness_mm`, `length_m`, `schedule`, `quantity`, `unit`, `min_stock_level`, `vendor_id`, `rate_per_unit`, `location`, `is_active`) VALUES
('PIPE-SS-001', 'pipe', 'SS304', 50.00, 3.50, 6.00, 'SCH40', 100, 'pieces', 20, 1, 150.00, 'Warehouse A', 1),
('PIPE-SS-002', 'pipe', 'SS304', 75.00, 4.00, 6.00, 'SCH40', 75, 'pieces', 15, 1, 225.00, 'Warehouse A', 1),
('PIPE-CS-001', 'pipe', 'Carbon Steel', 100.00, 5.00, 6.00, 'SCH80', 50, 'pieces', 10, 1, 300.00, 'Warehouse B', 1),
('FIT-ELB-001', 'elbow', 'SS304', 50.00, NULL, NULL, 'SCH40', 200, 'pieces', 50, 2, 25.00, 'Warehouse C', 1),
('FIT-TEE-001', 'tee', 'SS304', 50.00, NULL, NULL, 'SCH40', 150, 'pieces', 40, 2, 35.00, 'Warehouse C', 1),
('FIT-FLG-001', 'flange', 'SS304', 100.00, NULL, NULL, '150#', 80, 'pieces', 20, 2, 75.00, 'Warehouse C', 1),
('VLV-GATE-001', 'valve', 'SS304', 50.00, NULL, NULL, NULL, 30, 'pieces', 10, 3, 250.00, 'Warehouse D', 1),
('FIT-RED-001', 'reducer', 'SS304', 75.00, NULL, NULL, 'SCH40', 60, 'pieces', 15, 2, 40.00, 'Warehouse C', 1);

-- Insert Assignments
INSERT INTO `assignments` (`assignment_no`, `engineer_id`, `project_name`, `site_location`, `latitude`, `longitude`, `start_date`, `end_date`, `status`, `assigned_by`, `remarks`) VALUES
('ASSIGN-2024-001', 1, 'Refinery Pipeline Project', 'Houston Industrial Area', 29.7604, -95.3698, '2024-01-01', '2024-06-30', 'active', 1, 'Main pipeline installation'),
('ASSIGN-2024-002', 2, 'Chemical Plant Piping', 'Dallas Chemical Zone', 32.7767, -96.7970, '2024-02-01', '2024-08-31', 'active', 1, 'High-pressure piping system');

-- Insert Assignment Items
INSERT INTO `assignment_items` (`assignment_id`, `inventory_item_id`, `quantity_issued`, `quantity_returned`, `quantity_used`, `issued_date`, `remarks`) VALUES
(1, 1, 20, 0, 0, '2024-01-05', 'Initial stock for refinery project'),
(1, 4, 50, 0, 0, '2024-01-05', 'Elbows for pipeline bends'),
(2, 2, 15, 0, 0, '2024-02-05', 'Pipes for chemical plant');

-- Insert Sample DPRs
INSERT INTO `dprs` (`dpr_no`, `engineer_id`, `assignment_id`, `report_date`, `shift`, `start_time`, `end_time`, `work_description`, `latitude`, `longitude`, `weather_condition`, `manpower_count`, `equipment_used`, `status`, `submitted_at`) VALUES
('DPR-2024-001', 1, 1, '2024-01-10', 'morning', '08:00:00', '17:00:00', 'Installed 5 pipes of 50mm SS304 in Section A. Completed welding joints.', 29.7604, -95.3698, 'Clear', 8, 'Welding Machine, Crane', 'approved', '2024-01-10 17:30:00'),
('DPR-2024-002', 1, 1, '2024-01-11', 'morning', '08:00:00', '17:00:00', 'Installed 10 elbows and 3 tees. Pressure testing completed.', 29.7604, -95.3698, 'Partly Cloudy', 8, 'Pressure Test Pump', 'approved', '2024-01-11 17:30:00'),
('DPR-2024-003', 2, 2, '2024-02-10', 'morning', '08:00:00', '17:00:00', 'Started foundation work for pipe supports. Material received.', 32.7767, -96.7970, 'Clear', 6, 'Excavator', 'submitted', '2024-02-10 17:30:00');

-- Insert DPR Fittings
INSERT INTO `dpr_fittings` (`dpr_id`, `inventory_item_id`, `quantity_used`, `unit`, `location_installed`, `remarks`) VALUES
(1, 1, 5, 'pieces', 'Section A', 'Main pipeline'),
(2, 4, 10, 'pieces', 'Section A-B', 'Pipeline bends'),
(2, 5, 3, 'pieces', 'Section A', 'Branch connections');

-- Insert Targets
INSERT INTO `targets` (`target_type`, `engineer_id`, `assignment_id`, `target_period_start`, `target_period_end`, `target_description`, `target_quantity`, `target_unit`, `achieved_quantity`, `achievement_percentage`, `status`, `created_by`) VALUES
('monthly', 1, 1, '2024-01-01', '2024-01-31', 'Install pipeline sections', 50, 'meters', 35, 70.00, 'in_progress', 1),
('weekly', 1, 1, '2024-01-08', '2024-01-14', 'Complete welding joints', 20, 'joints', 15, 75.00, 'in_progress', 1),
('monthly', 2, 2, '2024-02-01', '2024-02-29', 'Install pipe supports', 30, 'supports', 10, 33.33, 'in_progress', 1);

-- Insert Audit Logs (Sample)
INSERT INTO `audit_logs` (`user_id`, `action`, `table_name`, `record_id`, `old_values`, `new_values`, `ip_address`, `user_agent`) VALUES
(1, 'LOGIN', NULL, NULL, NULL, NULL, '192.168.1.100', 'Mozilla/5.0'),
(1, 'CREATE_ASSIGNMENT', 'assignments', 1, NULL, '{"assignment_no": "ASSIGN-2024-001"}', '192.168.1.100', 'Mozilla/5.0'),
(2, 'SUBMIT_DPR', 'dprs', 1, NULL, '{"status": "submitted"}', '192.168.1.101', 'Mozilla/5.0');

COMMIT;

-- ============================================
-- END OF DATABASE SCHEMA
-- ============================================
