-- TASK-PRO / TASK AD MAISON final specification upgrade
-- Back up the database before import.

ALTER TABLE users
 ADD COLUMN reserved_balance DECIMAL(12,2) NOT NULL DEFAULT 0,
 ADD COLUMN pending_withdrawal DECIMAL(12,2) NOT NULL DEFAULT 0,
 ADD COLUMN total_earnings DECIMAL(12,2) NOT NULL DEFAULT 0,
 ADD COLUMN total_deposits DECIMAL(12,2) NOT NULL DEFAULT 0,
 ADD COLUMN total_withdrawals DECIMAL(12,2) NOT NULL DEFAULT 0;

ALTER TABLE tasks
 MODIFY status ENUM('pending','active','inactive','rejected','cancelled','completed') NOT NULL DEFAULT 'active',
 ADD COLUMN owner_id BIGINT UNSIGNED NULL,
 ADD COLUMN category VARCHAR(80) NOT NULL DEFAULT 'General',
 ADD COLUMN quantity INT UNSIGNED NOT NULL DEFAULT 1,
 ADD COLUMN remaining_quantity INT UNSIGNED NOT NULL DEFAULT 1,
 ADD COLUMN proof_type ENUM('screenshot','text','link','both') NOT NULL DEFAULT 'screenshot',
 ADD COLUMN instructions TEXT NULL,
 ADD COLUMN additional_info TEXT NULL,
 ADD COLUMN reserved_budget DECIMAL(12,2) NOT NULL DEFAULT 0;

ALTER TABLE task_submissions
 ADD COLUMN proof_type VARCHAR(30) NULL,
 ADD COLUMN proof_file VARCHAR(255) NULL,
 ADD COLUMN reviewed_by BIGINT UNSIGNED NULL,
 ADD COLUMN review_note VARCHAR(500) NULL,
 ADD COLUMN under_review_at DATETIME NULL,
 ADD COLUMN appeal_text TEXT NULL,
 ADD COLUMN appeal_status ENUM('none','pending','accepted','rejected') NOT NULL DEFAULT 'none';

ALTER TABLE deposit_methods
 ADD COLUMN min_amount DECIMAL(12,2) NOT NULL DEFAULT 100,
 ADD COLUMN max_amount DECIMAL(12,2) NOT NULL DEFAULT 100000;

ALTER TABLE withdrawals
 MODIFY status ENUM('pending','completed','rejected','failed') NOT NULL DEFAULT 'pending',
 ADD COLUMN method_id BIGINT UNSIGNED NULL,
 ADD COLUMN account_details VARCHAR(190) NULL,
 ADD COLUMN fee DECIMAL(12,2) NOT NULL DEFAULT 0,
 ADD COLUMN reviewed_by BIGINT UNSIGNED NULL,
 ADD COLUMN review_note VARCHAR(500) NULL,
 ADD COLUMN reviewed_at DATETIME NULL;

CREATE TABLE IF NOT EXISTS deposits (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 method_id BIGINT UNSIGNED NOT NULL,
 amount DECIMAL(12,2) NOT NULL,
 sender_details VARCHAR(190) NULL,
 transaction_reference VARCHAR(120) NOT NULL,
 proof_file VARCHAR(255) NULL,
 status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
 reviewed_by BIGINT UNSIGNED NULL,
 review_note VARCHAR(500) NULL,
 reviewed_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY unique_deposit_reference(method_id,transaction_reference),
 INDEX idx_deposit_status(status,created_at),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (method_id) REFERENCES deposit_methods(id),
 FOREIGN KEY (reviewed_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS withdrawal_methods (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 logo VARCHAR(255) NULL,
 instructions TEXT NULL,
 min_amount DECIMAL(12,2) NOT NULL DEFAULT 100,
 max_amount DECIMAL(12,2) NOT NULL DEFAULT 100000,
 fee DECIMAL(12,2) NOT NULL DEFAULT 0,
 status ENUM('active','inactive') NOT NULL DEFAULT 'active',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS boost_packages (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 duration_minutes INT UNSIGNED NOT NULL,
 price DECIMAL(12,2) NOT NULL,
 status ENUM('active','inactive') NOT NULL DEFAULT 'active',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS task_boosts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 task_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 package_id BIGINT UNSIGNED NULL,
 package_name VARCHAR(100) NOT NULL,
 amount DECIMAL(12,2) NOT NULL,
 starts_at DATETIME NOT NULL,
 ends_at DATETIME NOT NULL,
 status ENUM('active','expired','cancelled') NOT NULL DEFAULT 'active',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_boost_active(task_id,status,ends_at),
 FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (package_id) REFERENCES boost_packages(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NULL,
 title VARCHAR(180) NOT NULL,
 body TEXT NOT NULL,
 type VARCHAR(40) NOT NULL DEFAULT 'general',
 is_read TINYINT(1) NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_notification_user(user_id,is_read,created_at),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS support_tickets (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 subject VARCHAR(180) NOT NULL,
 message TEXT NOT NULL,
 status ENUM('open','answered','closed') NOT NULL DEFAULT 'open',
 admin_reply TEXT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS wallet_ledger (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 type VARCHAR(50) NOT NULL,
 debit DECIMAL(12,2) NOT NULL DEFAULT 0,
 credit DECIMAL(12,2) NOT NULL DEFAULT 0,
 balance_after DECIMAL(12,2) NOT NULL,
 reserved_after DECIMAL(12,2) NOT NULL DEFAULT 0,
 reference_type VARCHAR(50) NULL,
 reference_id BIGINT UNSIGNED NULL,
 description VARCHAR(255) NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_wallet_user_created(user_id,created_at),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO boost_packages(name,duration_minutes,price,status) VALUES
 ('Basic Boost',60,10,'active'),
 ('Popular Boost',360,30,'active'),
 ('Premium Boost',1440,50,'active');
