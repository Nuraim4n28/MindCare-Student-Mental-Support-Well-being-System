-- MindCare UTeM Email & Password Reset Database Update
USE mindcare_db;

-- 1. Add email_verified and avatar_path columns to users table
ALTER TABLE users
    ADD COLUMN email_verified TINYINT(1) NOT NULL DEFAULT 1 AFTER status,
    ADD COLUMN avatar_path VARCHAR(255) NULL DEFAULT NULL AFTER email_verified;

-- 2. Table for Sign Up 6-digit Email OTP Verification
CREATE TABLE IF NOT EXISTS email_verifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    email VARCHAR(120) NOT NULL,
    otp_code VARCHAR(10) NOT NULL,
    expires_at DATETIME NOT NULL,
    is_used TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ev_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. Table for Forgot Password Tokens (15-min expiry)
CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    email VARCHAR(120) NOT NULL,
    reset_code VARCHAR(10) NOT NULL,
    token VARCHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    is_used TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pr_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Update existing demo accounts to UTeM domains
UPDATE users SET email = 'admin@utem.edu.my' WHERE email = 'admin@mindcare.edu.my';
UPDATE users SET email = 'hazrul.esa@utem.edu.my' WHERE email = 'hazrul.esa@mindcare.edu.my';
UPDATE users SET email = 'azri.ilies@utem.edu.my' WHERE email = 'azri.ilies@mindcare.edu.my';
UPDATE users SET email = 'musliha.yusoff@utem.edu.my' WHERE email = 'musliha.yusoff@mindcare.edu.my';
UPDATE users SET email = 'eza.kalil@utem.edu.my' WHERE email = 'eza.kalil@mindcare.edu.my';
UPDATE users SET email = 'marsitah.abubakar@utem.edu.my' WHERE email = 'marsitah.abubakar@mindcare.edu.my';
UPDATE users SET email = 'aisyah@student.utem.edu.my' WHERE email = 'aisyah@student.mindcare.edu.my';

UPDATE counsellors SET email = 'hazrul.esa@utem.edu.my' WHERE email = 'hazrul.esa@mindcare.edu.my';
UPDATE counsellors SET email = 'azri.ilies@utem.edu.my' WHERE email = 'azri.ilies@mindcare.edu.my';
UPDATE counsellors SET email = 'musliha.yusoff@utem.edu.my' WHERE email = 'musliha.yusoff@mindcare.edu.my';
UPDATE counsellors SET email = 'eza.kalil@utem.edu.my' WHERE email = 'eza.kalil@mindcare.edu.my';
UPDATE counsellors SET email = 'marsitah.abubakar@utem.edu.my' WHERE email = 'marsitah.abubakar@mindcare.edu.my';