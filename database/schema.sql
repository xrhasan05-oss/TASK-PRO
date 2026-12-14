CREATE DATABASE IF NOT EXISTS task_ad_maison CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE task_ad_maison;

CREATE TABLE users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 unique_user_id VARCHAR(32) NOT NULL UNIQUE,
 name VARCHAR(100) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 balance DECIMAL(12,2) NOT NULL DEFAULT 0,
 status ENUM('active','blocked') NOT NULL DEFAULT 'active',
 referral_code VARCHAR(20) NOT NULL UNIQUE,
 referred_by BIGINT UNSIGNED NULL,
 last_login_bonus DATE NULL,
 reset_token VARCHAR(64) NULL,
 reset_expires DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (referred_by) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_status (status)
) ENGINE=InnoDB;

CREATE TABLE admins (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE tasks (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 title VARCHAR(180) NOT NULL,
 description TEXT NOT NULL,
 task_link VARCHAR(500) NULL,
 reward DECIMAL(12,2) NOT NULL,
 status ENUM('active','inactive') NOT NULL DEFAULT 'active',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_status (status)
) ENGINE=InnoDB;

CREATE TABLE task_submissions (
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

CREATE TABLE ads (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 provider ENUM('Monetag','Adsterra','Custom') NOT NULL DEFAULT 'Custom',
 ad_code TEXT NULL,
 reward DECIMAL(12,2) NOT NULL DEFAULT 0,
 daily_limit INT UNSIGNED NOT NULL DEFAULT 10,
 status ENUM('active','inactive') NOT NULL DEFAULT 'active',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE ad_views (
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

CREATE TABLE transactions (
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

CREATE TABLE redeem_codes (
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

CREATE TABLE withdrawals (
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

CREATE TABLE referrals (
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

CREATE TABLE daily_bonus (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 bonus_date DATE NOT NULL,
 amount DECIMAL(12,2) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY unique_daily_bonus (user_id,bonus_date),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE settings (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 setting_key VARCHAR(100) NOT NULL UNIQUE,
 setting_value TEXT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE announcements (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 title VARCHAR(180) NOT NULL,
 body TEXT NOT NULL,
 status ENUM('active','inactive') NOT NULL DEFAULT 'active',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO settings(setting_key,setting_value) VALUES
 ('site_name','TASK AD MAISON'),('minimum_withdraw','100'),
 ('daily_bonus','10'),('referral_bonus','20'),('telegram_support','');
