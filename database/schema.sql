CREATE TABLE IF NOT EXISTS users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 unique_user_id VARCHAR(32) NOT NULL UNIQUE,
 name VARCHAR(100) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 balance DECIMAL(12,2) NOT NULL DEFAULT 0,
 status ENUM('pending','active','blocked') NOT NULL DEFAULT 'pending',
 referral_code VARCHAR(20) NOT NULL UNIQUE,
 referred_by BIGINT UNSIGNED NULL,
 last_login_bonus DATE NULL,
 reset_token VARCHAR(64) NULL,
 reset_expires DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (referred_by) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_status (status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admins (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tasks (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 title VARCHAR(180) NOT NULL,
 description TEXT NOT NULL,
 task_link VARCHAR(500) NULL,
 reward DECIMAL(12,2) NOT NULL,
 status ENUM('active','inactive') NOT NULL DEFAULT 'active',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_status (status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS task_submissions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 task_id BIGINT UNSIGNED NOT NULL,
 proof TEXT NULL,
 status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
 reward DECIMAL(12,2) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY unique_task_submission (user_id,task_id),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ads (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 provider ENUM('Monetag','Adsterra','Custom') NOT NULL DEFAULT 'Custom',
 ad_code TEXT NULL,
 reward DECIMAL(12,2) NOT NULL DEFAULT 0,
 daily_limit INT UNSIGNED NOT NULL DEFAULT 10,
 status ENUM('active','inactive') NOT NULL DEFAULT 'active',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ad_views (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 ad_id BIGINT UNSIGNED NOT NULL,
 view_date DATE NOT NULL,
 nonce VARCHAR(64) NOT NULL UNIQUE,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (ad_id) REFERENCES ads(id) ON DELETE CASCADE,
 INDEX idx_daily_ad (user_id,ad_id,view_date)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS transactions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 transaction_id VARCHAR(64) NOT NULL UNIQUE,
 type ENUM('earning','withdraw','bonus','referral','task','ad','admin') NOT NULL,
 amount DECIMAL(12,2) NOT NULL,
 status ENUM('completed','pending','rejected','failed') NOT NULL DEFAULT 'completed',
 description VARCHAR(255) NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX idx_user_date (user_id,created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS redeem_codes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 code VARCHAR(255) NOT NULL,
 amount DECIMAL(12,2) NOT NULL,
 status ENUM('available','used') NOT NULL DEFAULT 'available',
 used_by BIGINT UNSIGNED NULL,
 used_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY unique_redeem_code (code),
 FOREIGN KEY (used_by) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_stock (amount,status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS withdrawals (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 transaction_id VARCHAR(64) NOT NULL UNIQUE,
 user_id BIGINT UNSIGNED NOT NULL,
 amount DECIMAL(12,2) NOT NULL,
 redeem_code_id BIGINT UNSIGNED NULL,
 status ENUM('completed','failed') NOT NULL DEFAULT 'completed',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (redeem_code_id) REFERENCES redeem_codes(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS referrals (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 referrer_id BIGINT UNSIGNED NOT NULL,
 referred_id BIGINT UNSIGNED NOT NULL,
 bonus DECIMAL(12,2) NOT NULL DEFAULT 0,
 status ENUM('completed','pending') NOT NULL DEFAULT 'completed',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY unique_referral (referrer_id,referred_id),
 FOREIGN KEY (referrer_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (referred_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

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

CREATE TABLE IF NOT EXISTS daily_bonus (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 bonus_date DATE NOT NULL,
 amount DECIMAL(12,2) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY unique_daily_bonus (user_id,bonus_date),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS settings (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 setting_key VARCHAR(100) NOT NULL UNIQUE,
 setting_value TEXT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS announcements (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 title VARCHAR(180) NOT NULL,
 body TEXT NOT NULL,
 status ENUM('active','inactive') NOT NULL DEFAULT 'active',
 is_popup TINYINT(1) NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO settings(setting_key,setting_value) VALUES
 ('site_name','TASK AD MAISON'),('minimum_withdraw','100'),
 ('daily_bonus','10'),('activation_fee','20'),
 ('activation_referral_commission','10'),('task_referral_percent','5'),
 ('telegram_support','');
