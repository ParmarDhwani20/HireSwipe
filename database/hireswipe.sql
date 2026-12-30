-- HireSwipe Phase 1 database
-- Import this one file in phpMyAdmin. It creates the database, the tables,
-- the reference lists and the sample data.
-- WARNING: importing it again resets all HireSwipe tables to the sample data.

CREATE DATABASE IF NOT EXISTS hireswipe CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hireswipe;
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS subscriptions, notification_settings, notifications, interviews, invitations,
  applications, candidate_interests, candidate_rejections, job_rejections, jobs, seeker_traits,
  seeker_industries, seeker_tickets, seeker_profiles, employer_profiles, setup_drafts,
  company_traits, industries, users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------- accounts
CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  phone VARCHAR(20) NULL,
  phone_verified_at TIMESTAMP NULL DEFAULT NULL,
  password_hash VARCHAR(255) NULL COMMENT 'NULL for accounts made with Google',
  first_name VARCHAR(100) NULL,
  last_name VARCHAR(100) NULL,
  auth_method ENUM('password','google') NOT NULL DEFAULT 'password',
  google_id VARCHAR(64) NULL UNIQUE,
  notifications_on TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'master switch (J4)',
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Answers of a half-finished setup wizard, so nothing is lost on sign out
CREATE TABLE setup_drafts (
  user_id INT UNSIGNED NOT NULL,
  role ENUM('employer','seeker') NOT NULL,
  data LONGTEXT NOT NULL COMMENT 'JSON',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, role),
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- reference lists
CREATE TABLE industries (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL UNIQUE,
  description VARCHAR(255) NOT NULL DEFAULT '',
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE company_traits (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE COMMENT 'What I look for in a company (9.3)',
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- profiles
CREATE TABLE employer_profiles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL UNIQUE,
  company_name VARCHAR(255) NOT NULL,
  contact_number VARCHAR(20) NULL,
  company_email VARCHAR(190) NULL,
  address VARCHAR(500) NOT NULL,
  latitude DECIMAL(10,7) NOT NULL,
  longitude DECIMAL(10,7) NOT NULL,
  industry_id INT UNSIGNED NOT NULL,
  position VARCHAR(255) NOT NULL,
  employment_type ENUM('Full time','Part time','Internship') NOT NULL,
  salary INT UNSIGNED NOT NULL,
  job_detail TEXT NOT NULL,
  logo VARCHAR(255) NOT NULL,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (industry_id) REFERENCES industries(id)
) ENGINE=InnoDB;

CREATE TABLE seeker_profiles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL UNIQUE,
  name VARCHAR(255) NOT NULL,
  age TINYINT UNSIGNED NOT NULL,
  address VARCHAR(500) NOT NULL,
  latitude DECIMAL(10,7) NOT NULL,
  longitude DECIMAL(10,7) NOT NULL,
  nationality VARCHAR(255) NOT NULL,
  qualification VARCHAR(255) NOT NULL,
  experience TINYINT UNSIGNED NOT NULL COMMENT 'whole years',
  salary INT UNSIGNED NOT NULL COMMENT 'expected salary',
  employment_type ENUM('Full time','Half time','Casual') NOT NULL,
  about TEXT NULL,
  work_type ENUM('On-site','Hybrid','Remote') NULL,
  picture VARCHAR(255) NOT NULL,
  cv_file VARCHAR(255) NOT NULL,
  cv_name VARCHAR(255) NOT NULL,
  cv_size INT UNSIGNED NOT NULL DEFAULT 0,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT chk_experience_age CHECK (experience < age),
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE seeker_tickets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  seeker_id INT UNSIGNED NOT NULL,
  slot TINYINT UNSIGNED NOT NULL,
  name VARCHAR(255) NOT NULL,
  file VARCHAR(255) NULL,
  file_name VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE (seeker_id, slot),
  CONSTRAINT chk_slot CHECK (slot BETWEEN 1 AND 5),
  FOREIGN KEY (seeker_id) REFERENCES seeker_profiles(id)
) ENGINE=InnoDB;

CREATE TABLE seeker_industries (
  seeker_id INT UNSIGNED NOT NULL,
  industry_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (seeker_id, industry_id),
  FOREIGN KEY (seeker_id) REFERENCES seeker_profiles(id),
  FOREIGN KEY (industry_id) REFERENCES industries(id)
) ENGINE=InnoDB;

CREATE TABLE seeker_traits (
  seeker_id INT UNSIGNED NOT NULL,
  trait_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (seeker_id, trait_id),
  FOREIGN KEY (seeker_id) REFERENCES seeker_profiles(id),
  FOREIGN KEY (trait_id) REFERENCES company_traits(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- jobs
CREATE TABLE jobs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  employer_id INT UNSIGNED NOT NULL,
  title VARCHAR(255) NOT NULL,
  description TEXT NULL,
  position VARCHAR(255) NOT NULL COMMENT 'role of the person who posted it',
  employment_type ENUM('Full time','Part time','Internship') NOT NULL,
  job_type ENUM('Full time','Part time','Casual','Contract','Temporary','Internship','Volunteer','Other') NOT NULL,
  workplace_type ENUM('On-site','Hybrid','Remote') NOT NULL,
  experience TINYINT UNSIGNED NOT NULL,
  salary INT UNSIGNED NOT NULL,
  address VARCHAR(500) NOT NULL,
  latitude DECIMAL(10,7) NOT NULL,
  longitude DECIMAL(10,7) NOT NULL,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (employer_id, is_deleted),
  FOREIGN KEY (employer_id) REFERENCES employer_profiles(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- swipes
CREATE TABLE job_rejections (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  seeker_id INT UNSIGNED NOT NULL,
  job_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE (seeker_id, job_id),
  FOREIGN KEY (seeker_id) REFERENCES seeker_profiles(id),
  FOREIGN KEY (job_id) REFERENCES jobs(id)
) ENGINE=InnoDB;

CREATE TABLE candidate_rejections (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  employer_id INT UNSIGNED NOT NULL,
  seeker_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE (employer_id, seeker_id),
  FOREIGN KEY (employer_id) REFERENCES employer_profiles(id),
  FOREIGN KEY (seeker_id) REFERENCES seeker_profiles(id)
) ENGINE=InnoDB;

-- Employer accepted a candidate card. It covers all of that employer's jobs.
CREATE TABLE candidate_interests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  employer_id INT UNSIGNED NOT NULL,
  seeker_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE (employer_id, seeker_id),
  FOREIGN KEY (employer_id) REFERENCES employer_profiles(id),
  FOREIGN KEY (seeker_id) REFERENCES seeker_profiles(id)
) ENGINE=InnoDB;

-- One row per job seeker + job. Interest, application and match live here.
CREATE TABLE applications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  seeker_id INT UNSIGNED NOT NULL,
  employer_id INT UNSIGNED NOT NULL,
  job_id INT UNSIGNED NOT NULL,
  applied TINYINT(1) NOT NULL DEFAULT 0,
  applied_at TIMESTAMP NULL DEFAULT NULL,
  seeker_interested TINYINT(1) NOT NULL DEFAULT 0,
  employer_interested TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE (seeker_id, job_id),
  INDEX (employer_id, applied),
  FOREIGN KEY (seeker_id) REFERENCES seeker_profiles(id),
  FOREIGN KEY (employer_id) REFERENCES employer_profiles(id),
  FOREIGN KEY (job_id) REFERENCES jobs(id)
) ENGINE=InnoDB;

CREATE TABLE invitations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  employer_id INT UNSIGNED NOT NULL,
  seeker_id INT UNSIGNED NOT NULL,
  job_id INT UNSIGNED NOT NULL,
  status ENUM('pending','accepted','declined') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE (seeker_id, job_id),
  FOREIGN KEY (employer_id) REFERENCES employer_profiles(id),
  FOREIGN KEY (seeker_id) REFERENCES seeker_profiles(id),
  FOREIGN KEY (job_id) REFERENCES jobs(id)
) ENGINE=InnoDB;

CREATE TABLE interviews (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  application_id INT UNSIGNED NOT NULL UNIQUE COMMENT 'one interview per job seeker + job',
  source ENUM('match','invitation') NOT NULL,
  meeting_link VARCHAR(255) NOT NULL,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (application_id) REFERENCES applications(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- notifications and plans
CREATE TABLE notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  role ENUM('employer','seeker') NOT NULL,
  title VARCHAR(255) NOT NULL,
  message VARCHAR(500) NOT NULL DEFAULT '',
  type VARCHAR(40) NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (user_id, role, is_read),
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- Only switches the user has changed are stored. No row means "on".
CREATE TABLE notification_settings (
  user_id INT UNSIGNED NOT NULL,
  role ENUM('employer','seeker') NOT NULL,
  setting_key VARCHAR(40) NOT NULL,
  is_on TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, role, setting_key),
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE subscriptions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  plan ENUM('trial','monthly','quarterly','yearly') NOT NULL,
  start_date DATETIME NOT NULL COMMENT 'UTC',
  end_date DATETIME NOT NULL COMMENT 'UTC',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (user_id, end_date),
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- ================================================================ reference lists (section 9)

INSERT INTO industries (id, name, description) VALUES
  (1, 'Consulting & Strategy', 'Business advice and planning'),
  (2, 'Design & Architecture', 'Buildings, interiors, graphics and products'),
  (3, 'Education & Training', 'Schools, colleges and coaching'),
  (4, 'Engineering', 'Civil, mechanical, electrical and more'),
  (5, 'Farming, Animal & Conservation', 'Farms, animal care and nature'),
  (6, 'Government & Defence', 'Public service and defence'),
  (7, 'Healthcare & Medical', 'Hospitals, clinics and care'),
  (8, 'Hospitality & Tourism', 'Hotels, food and travel'),
  (9, 'Human Resources & Recruitment', 'Hiring and people teams'),
  (10, 'Information & Communication Technology', 'Software, networks and IT support'),
  (11, 'Insurance & Superannuation', 'Insurance and retirement funds'),
  (12, 'Legal', 'Law firms and legal support'),
  (13, 'Manufacturing, Transport & Logistics', 'Factories, warehouses and delivery'),
  (14, 'Marketing & Communications', 'Brands, media and content'),
  (15, 'Mining, Resources & Energy', 'Mines, oil, gas and power'),
  (16, 'Real Estate & Property', 'Buying, selling and managing property'),
  (17, 'Retail & Consumer Products', 'Shops and consumer goods'),
  (18, 'Sales', 'Selling to people and companies');

INSERT INTO company_traits (id, name) VALUES
  (1, 'Dog friendly'),
  (2, 'Work from home'),
  (3, 'Remote work'),
  (4, 'Parental leave'),
  (5, 'Upskilling'),
  (6, 'Learning & development'),
  (7, 'Flexible hours'),
  (8, 'Growth opportunities'),
  (9, 'Travel'),
  (10, 'Staff discounts'),
  (11, 'Social events'),
  (12, 'Paid parking'),
  (13, 'Great culture'),
  (14, 'Woman CEO'),
  (15, 'Start-up company'),
  (16, 'Established company'),
  (17, 'Small company'),
  (18, 'Large company'),
  (19, 'Gym membership');

-- ================================================================ sample data
-- All people and companies are invented. Every sample account uses the password: Password@123

INSERT INTO users (id, email, phone, phone_verified_at, password_hash, created_at) VALUES
  (1, 'employer@hireswipe.test', '9000000001', NOW(), '$2y$10$3GpOF3sURXRP6J7FPbU.teve6qUC2pzA8OKepC1bXUbZEEuh90Vwu', NOW()),
  (2, 'seeker@hireswipe.test', '9000000002', NOW(), '$2y$10$3GpOF3sURXRP6J7FPbU.teve6qUC2pzA8OKepC1bXUbZEEuh90Vwu', NOW()),
  (3, 'both@hireswipe.test', '9000000003', NOW(), '$2y$10$3GpOF3sURXRP6J7FPbU.teve6qUC2pzA8OKepC1bXUbZEEuh90Vwu', NOW()),
  (4, 'new@hireswipe.test', '9000000004', NOW(), '$2y$10$3GpOF3sURXRP6J7FPbU.teve6qUC2pzA8OKepC1bXUbZEEuh90Vwu', NOW()),
  (5, 'expired@hireswipe.test', '9000000005', NOW(), '$2y$10$3GpOF3sURXRP6J7FPbU.teve6qUC2pzA8OKepC1bXUbZEEuh90Vwu', NOW()),
  (6, 'farm@hireswipe.test', '9000000006', NOW(), '$2y$10$3GpOF3sURXRP6J7FPbU.teve6qUC2pzA8OKepC1bXUbZEEuh90Vwu', NOW()),
  (7, 'clinic@hireswipe.test', '9000000007', NOW(), '$2y$10$3GpOF3sURXRP6J7FPbU.teve6qUC2pzA8OKepC1bXUbZEEuh90Vwu', NOW()),
  (8, 'logistics@hireswipe.test', '9000000008', NOW(), '$2y$10$3GpOF3sURXRP6J7FPbU.teve6qUC2pzA8OKepC1bXUbZEEuh90Vwu', NOW()),
  (9, 'riya@hireswipe.test', '9000000009', NOW(), '$2y$10$3GpOF3sURXRP6J7FPbU.teve6qUC2pzA8OKepC1bXUbZEEuh90Vwu', NOW()),
  (10, 'kabir@hireswipe.test', '9000000010', NOW(), '$2y$10$3GpOF3sURXRP6J7FPbU.teve6qUC2pzA8OKepC1bXUbZEEuh90Vwu', NOW()),
  (11, 'sneha@hireswipe.test', '9000000011', NOW(), '$2y$10$3GpOF3sURXRP6J7FPbU.teve6qUC2pzA8OKepC1bXUbZEEuh90Vwu', NOW()),
  (12, 'imran@hireswipe.test', '9000000012', NOW(), '$2y$10$3GpOF3sURXRP6J7FPbU.teve6qUC2pzA8OKepC1bXUbZEEuh90Vwu', NOW()),
  (13, 'pooja@hireswipe.test', '9000000013', NOW(), '$2y$10$3GpOF3sURXRP6J7FPbU.teve6qUC2pzA8OKepC1bXUbZEEuh90Vwu', NOW()),
  (14, 'dev@hireswipe.test', '9000000014', NOW(), '$2y$10$3GpOF3sURXRP6J7FPbU.teve6qUC2pzA8OKepC1bXUbZEEuh90Vwu', NOW()),
  (15, 'ananya@hireswipe.test', '9000000015', NOW(), '$2y$10$3GpOF3sURXRP6J7FPbU.teve6qUC2pzA8OKepC1bXUbZEEuh90Vwu', NOW()),
  (16, 'rahul@hireswipe.test', '9000000016', NOW(), '$2y$10$3GpOF3sURXRP6J7FPbU.teve6qUC2pzA8OKepC1bXUbZEEuh90Vwu', NOW()),
  (17, 'fatima@hireswipe.test', '9000000017', NOW(), '$2y$10$3GpOF3sURXRP6J7FPbU.teve6qUC2pzA8OKepC1bXUbZEEuh90Vwu', NOW()),
  (18, 'vikram@hireswipe.test', '9000000018', NOW(), '$2y$10$3GpOF3sURXRP6J7FPbU.teve6qUC2pzA8OKepC1bXUbZEEuh90Vwu', NOW()),
  (19, 'nisha@hireswipe.test', '9000000019', NOW(), '$2y$10$3GpOF3sURXRP6J7FPbU.teve6qUC2pzA8OKepC1bXUbZEEuh90Vwu', NOW()),
  (20, 'joseph@hireswipe.test', '9000000020', NOW(), '$2y$10$3GpOF3sURXRP6J7FPbU.teve6qUC2pzA8OKepC1bXUbZEEuh90Vwu', NOW());

INSERT INTO subscriptions (user_id, plan, start_date, end_date)
  SELECT id, 'yearly', UTC_TIMESTAMP(), DATE_ADD(UTC_TIMESTAMP(), INTERVAL 1 YEAR) FROM users WHERE email <> 'expired@hireswipe.test';
-- This account shows the "trial has expired" screen
INSERT INTO subscriptions (user_id, plan, start_date, end_date) VALUES
  (5, 'trial', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 20 DAY), DATE_SUB(UTC_TIMESTAMP(), INTERVAL 6 DAY));

INSERT INTO employer_profiles (id, user_id, company_name, contact_number, company_email, address, latitude, longitude, industry_id, position, employment_type, salary, job_detail, logo) VALUES
  (1, 1, 'Bluekite Software', '9000000001', 'employer@hireswipe.test', 'Navrangpura, Ahmedabad, Gujarat', 23.0365, 72.5611, 10, 'HR Manager', 'Full time', 45000, 'We build billing and booking software for small shops. We usually hire PHP, front end and support people.', 'sample/logo-kite.png'),
  (2, 3, 'Harbour Cafe', '9000000003', 'both@hireswipe.test', 'Adajan, Surat, Gujarat', 21.1959, 72.7933, 8, 'Owner', 'Part time', 18000, 'A busy cafe near the river. We hire baristas, cooks and counter staff, often students.', 'sample/logo-cup.png'),
  (3, 6, 'Greenfield Farms', '9000000006', 'farm@hireswipe.test', 'Kalawad Road, Rajkot, Gujarat', 22.2847, 70.7746, 5, 'Farm Manager', 'Full time', 22000, 'We grow vegetables and run a small dairy. We hire field, dairy and packing staff.', 'sample/logo-leaf.png'),
  (4, 7, 'Citycare Clinic', '9000000007', 'clinic@hireswipe.test', 'Alkapuri, Vadodara, Gujarat', 22.3107, 73.1707, 7, 'Admin Head', 'Full time', 30000, 'A day clinic with four doctors. We hire nurses, lab staff and front desk people.', 'sample/logo-plus.png'),
  (5, 8, 'Swiftway Logistics', '9000000008', 'logistics@hireswipe.test', 'Andheri East, Mumbai, Maharashtra', 19.1155, 72.8727, 13, 'Operations Lead', 'Full time', 28000, 'Warehouses and last mile delivery in three cities. We hire drivers, packers and planners.', 'sample/logo-arrow.png');

INSERT INTO seeker_profiles (id, user_id, name, age, address, latitude, longitude, nationality, qualification, experience, salary, employment_type, about, work_type, picture, cv_file, cv_name, cv_size) VALUES
  (1, 2, 'Arjun Mehta', 24, 'Navrangpura, Ahmedabad, Gujarat', 23.0365, 72.5611, 'Indian', 'MCA', 1, 38000, 'Full time', 'I like building simple web tools in PHP and JavaScript. I am looking for a team where I can learn quickly.', 'Hybrid', 'sample/person-arjun.png', 'sample/cv-arjun.pdf', 'Arjun_Mehta_CV.pdf', 2108),
  (2, 3, 'Kavya Nair', 29, 'Adajan, Surat, Gujarat', 21.1959, 72.7933, 'Indian', 'Diploma in Hotel Management', 6, 32000, 'Half time', 'I run a cafe and take short projects in hotel training.', 'On-site', 'sample/person-kavya.png', 'sample/cv-kavya.pdf', 'Kavya_Nair_CV.pdf', 2095),
  (3, 5, 'Harsh Solanki', 27, 'Kalawad Road, Rajkot, Gujarat', 22.2847, 70.7746, 'Indian', 'Bachelor of Commerce', 3, 26000, 'Full time', NULL, NULL, 'sample/person-harsh.png', 'sample/cv-harsh.pdf', 'Harsh_Solanki_CV.pdf', 1993),
  (4, 9, 'Riya Shah', 23, 'Navrangpura, Ahmedabad, Gujarat', 23.0365, 72.5611, 'Indian', 'B.Tech Computer Engineering', 1, 35000, 'Full time', 'Final year project on route planning. I enjoy backend work.', 'Hybrid', 'sample/person-riya.png', 'sample/cv-riya.pdf', 'Riya_Shah_CV.pdf', 2068),
  (5, 10, 'Kabir Khan', 31, 'Andheri East, Mumbai, Maharashtra', 19.1155, 72.8727, 'Indian', 'Higher Secondary', 9, 27000, 'Full time', 'Nine years of driving with no accidents.', 'On-site', 'sample/person-kabir.png', 'sample/cv-kabir.pdf', 'Kabir_Khan_CV.pdf', 2065),
  (6, 11, 'Sneha Patil', 26, 'Baner, Pune, Maharashtra', 18.559, 73.7868, 'Indian', 'B.Sc Nursing', 4, 34000, 'Full time', 'Ward and clinic experience.', 'On-site', 'sample/person-sneha.png', 'sample/cv-sneha.pdf', 'Sneha_Patil_CV.pdf', 2030),
  (7, 12, 'Imran Shaikh', 22, 'Adajan, Surat, Gujarat', 21.1959, 72.7933, 'Indian', 'Bachelor of Business Administration', 0, 18000, 'Casual', 'I am a student looking for evening shifts.', 'On-site', 'sample/person-imran.png', 'sample/cv-imran.pdf', 'Imran_Shaikh_CV.pdf', 2087),
  (8, 13, 'Pooja Desai', 34, 'Alkapuri, Vadodara, Gujarat', 22.3107, 73.1707, 'Indian', 'Master of Design', 11, 65000, 'Half time', 'Brand and packaging designer.', 'Remote', 'sample/person-pooja.png', 'sample/cv-pooja.pdf', 'Pooja_Desai_CV.pdf', 2051),
  (9, 14, 'Dev Trivedi', 28, 'Navrangpura, Ahmedabad, Gujarat', 23.0365, 72.5611, 'Indian', 'MCA', 5, 60000, 'Full time', 'Full stack developer. PHP, MySQL and Vue.', 'Remote', 'sample/person-dev.png', 'sample/cv-dev.pdf', 'Dev_Trivedi_CV.pdf', 2067),
  (10, 15, 'Ananya Rao', 25, 'Indiranagar, Bengaluru, Karnataka', 12.9719, 77.6412, 'Indian', 'Bachelor of Engineering', 2, 42000, 'Full time', 'I test hardware and write small scripts to automate it.', 'Hybrid', 'sample/person-ananya.png', 'sample/cv-ananya.pdf', 'Ananya_Rao_CV.pdf', 2066),
  (11, 16, 'Rahul Verma', 41, 'Malviya Nagar, Jaipur, Rajasthan', 26.853, 75.8047, 'Indian', 'Diploma in Agriculture', 18, 30000, 'Full time', 'Farm supervisor for vegetable and dairy farms.', 'On-site', 'sample/person-rahul.png', 'sample/cv-rahul.pdf', 'Rahul_Verma_CV.pdf', 2076),
  (12, 17, 'Fatima Sheikh', 30, 'Andheri East, Mumbai, Maharashtra', 19.1155, 72.8727, 'Indian', 'Bachelor of Law', 6, 55000, 'Full time', 'Contracts and employment law.', 'Hybrid', 'sample/person-fatima.png', 'sample/cv-fatima.pdf', 'Fatima_Sheikh_CV.pdf', 2042),
  (13, 18, 'Vikram Singh', 37, 'Baner, Pune, Maharashtra', 18.559, 73.7868, 'Indian', 'Bachelor of Engineering', 14, 72000, 'Full time', 'Plant maintenance lead.', 'On-site', 'sample/person-vikram.png', 'sample/cv-vikram.pdf', 'Vikram_Singh_CV.pdf', 2037),
  (14, 19, 'Nisha Jain', 24, 'Navrangpura, Ahmedabad, Gujarat', 23.0365, 72.5611, 'Indian', 'Bachelor of Arts', 2, 24000, 'Casual', 'Social media and store events.', 'Remote', 'sample/person-nisha.png', 'sample/cv-nisha.pdf', 'Nisha_Jain_CV.pdf', 2052),
  (15, 20, 'Joseph Dias', 45, 'Andheri East, Mumbai, Maharashtra', 19.1155, 72.8727, 'Indian', 'Higher Secondary', 22, 33000, 'Half time', 'Cook and shift lead.', 'On-site', 'sample/person-joseph.png', 'sample/cv-joseph.pdf', 'Joseph_Dias_CV.pdf', 2038);

INSERT INTO seeker_tickets (seeker_id, slot, name) VALUES
  (1, 1, 'AWS Cloud Practitioner'),
  (2, 1, 'Food safety certificate'),
  (2, 2, 'First aid certificate'),
  (3, 1, 'Tally certificate'),
  (4, 1, 'Oracle Java certificate'),
  (5, 1, 'Heavy vehicle licence'),
  (5, 2, 'Forklift licence'),
  (6, 1, 'Nursing council registration'),
  (6, 2, 'CPR certificate'),
  (7, 1, 'Food safety certificate'),
  (8, 1, 'Adobe certified professional'),
  (9, 1, 'Scrum master certificate'),
  (9, 2, 'AWS Developer Associate'),
  (10, 1, 'AutoCAD certificate'),
  (11, 1, 'Tractor licence'),
  (11, 2, 'Pesticide handling certificate'),
  (12, 1, 'Bar council enrolment'),
  (13, 1, 'Six Sigma green belt'),
  (14, 1, 'Google Ads certificate'),
  (15, 1, 'Food safety certificate'),
  (15, 2, 'Barista certificate');

INSERT INTO seeker_industries (seeker_id, industry_id) VALUES
  (1, 10),
  (1, 14),
  (2, 8),
  (2, 17),
  (3, 18),
  (4, 10),
  (5, 13),
  (6, 7),
  (7, 8),
  (7, 17),
  (7, 18),
  (8, 2),
  (8, 14),
  (9, 10),
  (10, 4),
  (10, 10),
  (11, 5),
  (12, 12),
  (12, 9),
  (13, 4),
  (13, 13),
  (14, 14),
  (14, 17),
  (15, 8);

INSERT INTO seeker_traits (seeker_id, trait_id) VALUES
  (1, 5),
  (1, 7),
  (1, 8),
  (2, 7),
  (2, 9),
  (4, 6),
  (4, 8),
  (4, 13),
  (5, 16),
  (5, 10),
  (6, 4),
  (6, 7),
  (7, 7),
  (7, 10),
  (7, 11),
  (8, 2),
  (8, 3),
  (8, 14),
  (9, 3),
  (9, 5),
  (9, 15),
  (10, 8),
  (10, 9),
  (11, 16),
  (12, 4),
  (12, 14),
  (13, 16),
  (13, 18),
  (14, 7),
  (14, 11),
  (15, 10),
  (15, 12);

INSERT INTO jobs (id, employer_id, title, description, position, employment_type, job_type, workplace_type, experience, salary, address, latitude, longitude, created_at) VALUES
  (1, 1, 'PHP Developer', 'Build and maintain PHP and MySQL modules of our billing product.\nYou will work with one senior developer and a tester.', 'HR Manager', 'Full time', 'Full time', 'Hybrid', 1, 40000, 'Navrangpura, Ahmedabad, Gujarat', 23.0365, 72.5611, DATE_SUB(NOW(), INTERVAL 105 HOUR)),
  (2, 1, 'Software Tester', 'Write test cases, run them before each release and report bugs clearly.', 'HR Manager', 'Full time', 'Full time', 'On-site', 2, 35000, 'Navrangpura, Ahmedabad, Gujarat', 23.0365, 72.5611, DATE_SUB(NOW(), INTERVAL 98 HOUR)),
  (3, 2, 'Barista', 'Make coffee, keep the counter clean and talk to guests. Training is given.', 'Owner', 'Part time', 'Part time', 'On-site', 0, 15000, 'Adajan, Surat, Gujarat', 21.1959, 72.7933, DATE_SUB(NOW(), INTERVAL 91 HOUR)),
  (4, 3, 'Dairy Assistant', 'Help with milking, feeding and cleaning. Early morning shift.', 'Farm Manager', 'Full time', 'Full time', 'On-site', 0, 16000, 'Kalawad Road, Rajkot, Gujarat', 22.2847, 70.7746, DATE_SUB(NOW(), INTERVAL 84 HOUR)),
  (5, 4, 'Staff Nurse', 'Day shift nurse for a four doctor clinic. No night duty.', 'Admin Head', 'Full time', 'Full time', 'On-site', 2, 32000, 'Alkapuri, Vadodara, Gujarat', 22.3107, 73.1707, DATE_SUB(NOW(), INTERVAL 77 HOUR)),
  (6, 5, 'Delivery Driver', 'Drive a small van on fixed city routes. A valid licence is needed.', 'Operations Lead', 'Full time', 'Contract', 'On-site', 2, 24000, 'Andheri East, Mumbai, Maharashtra', 19.1155, 72.8727, DATE_SUB(NOW(), INTERVAL 70 HOUR)),
  (7, 5, 'Warehouse Packer', 'Pack and label orders. Six day week with paid overtime.', 'Operations Lead', 'Full time', 'Temporary', 'On-site', 0, 17000, 'Andheri East, Mumbai, Maharashtra', 19.1155, 72.8727, DATE_SUB(NOW(), INTERVAL 63 HOUR)),
  (8, 4, 'Front Desk Executive', 'Greet patients, book visits and handle calls.', 'Admin Head', 'Part time', 'Part time', 'On-site', 1, 18000, 'Alkapuri, Vadodara, Gujarat', 22.3107, 73.1707, DATE_SUB(NOW(), INTERVAL 56 HOUR)),
  (9, 3, 'Farm Accountant', 'Keep daily books, pay suppliers and prepare monthly reports.', 'Farm Manager', 'Part time', 'Part time', 'Hybrid', 3, 25000, 'Kalawad Road, Rajkot, Gujarat', 22.2847, 70.7746, DATE_SUB(NOW(), INTERVAL 49 HOUR)),
  (10, 2, 'Weekend Cook', 'Cook breakfast and lunch on Saturday and Sunday.', 'Owner', 'Part time', 'Casual', 'On-site', 2, 12000, 'Adajan, Surat, Gujarat', 21.1959, 72.7933, DATE_SUB(NOW(), INTERVAL 42 HOUR)),
  (11, 1, 'Support Engineer', 'Answer customer questions by phone and email and log issues.', 'HR Manager', 'Full time', 'Full time', 'Remote', 0, 24000, 'Navrangpura, Ahmedabad, Gujarat', 23.0365, 72.5611, DATE_SUB(NOW(), INTERVAL 35 HOUR)),
  (12, 5, 'Route Planner', 'Plan daily delivery routes with a map tool and a spreadsheet.', 'Operations Lead', 'Full time', 'Full time', 'Hybrid', 1, 30000, 'Andheri East, Mumbai, Maharashtra', 19.1155, 72.8727, DATE_SUB(NOW(), INTERVAL 28 HOUR)),
  (13, 1, 'Front End Intern', 'Six month internship. Learn HTML, CSS and JavaScript on a live product.', 'HR Manager', 'Internship', 'Internship', 'Hybrid', 0, 12000, 'Navrangpura, Ahmedabad, Gujarat', 23.0365, 72.5611, DATE_SUB(NOW(), INTERVAL 21 HOUR)),
  (14, 4, 'Medical Records Assistant', 'Scan, name and file patient records.', 'Admin Head', 'Part time', 'Part time', 'On-site', 0, 15000, 'Alkapuri, Vadodara, Gujarat', 22.3107, 73.1707, DATE_SUB(NOW(), INTERVAL 14 HOUR)),
  (15, 5, 'Fleet App Developer', 'Improve our internal PHP app for drivers and dispatch.', 'Operations Lead', 'Full time', 'Full time', 'Remote', 1, 42000, 'Andheri East, Mumbai, Maharashtra', 19.1155, 72.8727, DATE_SUB(NOW(), INTERVAL 7 HOUR));

-- Swiftway already accepted Arjun, so his right swipe on their job makes a match

INSERT INTO candidate_interests (employer_id, seeker_id) VALUES
  (5, 1),
  (1, 9);

INSERT INTO applications (id, seeker_id, employer_id, job_id, applied, applied_at, seeker_interested, employer_interested) VALUES
  (1, 9, 1, 1, 1, DATE_SUB(NOW(), INTERVAL 2 DAY), 1, 1),
  (2, 4, 1, 1, 1, DATE_SUB(NOW(), INTERVAL 20 HOUR), 1, 0),
  (3, 10, 1, 2, 1, DATE_SUB(NOW(), INTERVAL 5 HOUR), 1, 0),
  (4, 1, 1, 1, 1, DATE_SUB(NOW(), INTERVAL 3 HOUR), 1, 0),
  (5, 1, 4, 8, 0, NULL, 1, 1);

INSERT INTO invitations (employer_id, seeker_id, job_id, status) VALUES
  (4, 1, 8, 'accepted'),
  (5, 1, 12, 'pending'),
  (2, 1, 3, 'pending'),
  (1, 14, 11, 'declined'),
  (1, 8, 13, 'pending');

INSERT INTO interviews (application_id, source, meeting_link) VALUES
  (1, 'match', 'https://meet.jit.si/HireSwipe-sample7f3a91c2'),
  (5, 'invitation', 'https://meet.jit.si/HireSwipe-sampleb84d06e1');

INSERT INTO notifications (user_id, role, title, message, type) VALUES
  (2, 'seeker', 'New invitation', 'Harbour Cafe invited you to Barista.', 'invitations'),
  (2, 'seeker', 'New invitation', 'Swiftway Logistics invited you to Route Planner.', 'invitations'),
  (1, 'employer', 'New applicant', 'Riya Shah applied to PHP Developer.', 'applicants'),
  (1, 'employer', 'New applicant', 'Ananya Rao applied to Software Tester.', 'applicants'),
  (1, 'employer', 'New applicant', 'Arjun Mehta applied to PHP Developer.', 'applicants');
