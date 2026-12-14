-- Back up the database, then import this file once using phpMyAdmin.
-- Required for existing installations; fresh installs already use schema.sql.
ALTER TABLE users
 MODIFY status ENUM('pending','active','blocked') NOT NULL DEFAULT 'pending';

ALTER TABLE announcements
 ADD COLUMN is_popup TINYINT(1) NOT NULL DEFAULT 0 AFTER status;

CREATE TABLE IF NOT EXISTS deposit_methods (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 account_details VARCHAR(190) NOT NULL,
 instructions TEXT NULL,
 status ENUM('active','inactive') NOT NULL DEFAULT 'active',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_deposit_method_status(status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activation_requests (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 deposit_method_id BIGINT UNSIGNED NOT NULL,
 amount DECIMAL(12,2) NOT NULL,
 sender_details VARCHAR(190) NOT NULL,
 transaction_reference VARCHAR(120) NOT NULL,
 status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
 reviewed_by BIGINT UNSIGNED NULL,
 reviewed_at DATETIME NULL,
 review_note VARCHAR(500) NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY unique_deposit_reference(deposit_method_id,transaction_reference),
 INDEX idx_activation_queue(status,created_at),
 INDEX idx_activation_user(user_id,status),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (deposit_method_id) REFERENCES deposit_methods(id),
 FOREIGN KEY (reviewed_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS referral_commissions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 referrer_id BIGINT UNSIGNED NOT NULL,
 referred_id BIGINT UNSIGNED NOT NULL,
 task_submission_id BIGINT UNSIGNED NOT NULL,
 earning_amount DECIMAL(12,2) NOT NULL,
 commission_percent DECIMAL(5,2) NOT NULL,
 commission_amount DECIMAL(12,2) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY unique_task_referral_commission(task_submission_id),
 INDEX idx_commission_referrer(referrer_id,created_at),
 FOREIGN KEY (referrer_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (referred_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (task_submission_id) REFERENCES task_submissions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO settings(setting_key,setting_value) VALUES
 ('activation_fee','20'),
 ('activation_referral_commission','10'),
 ('task_referral_percent','5');
