-- ============================================================
--  Tibebe Ghion Medical Laboratory Management System
--  Single Complete Database File
--  Database: lab_db
--  Compatible with: MySQL 5.7+ / MariaDB 10.3+
--  Import via: phpMyAdmin or mysql -u root lab_db < medlab.sql
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- ── Create & select database ──────────────────────────────────────────────
CREATE DATABASE IF NOT EXISTS `lab_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `lab_db`;

-- ============================================================
--  DROP TABLES (reverse dependency order)
-- ============================================================
DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `password_resets`;
DROP TABLE IF EXISTS `appointments`;
DROP TABLE IF EXISTS `test_results`;
DROP TABLE IF EXISTS `test_requests`;
DROP TABLE IF EXISTS `experiment_equipment`;
DROP TABLE IF EXISTS `lab_schedules`;
DROP TABLE IF EXISTS `experiments`;
DROP TABLE IF EXISTS `equipment`;
DROP TABLE IF EXISTS `patients`;
DROP TABLE IF EXISTS `lab_tests`;
DROP TABLE IF EXISTS `users`;

-- ============================================================
--  TABLE: users
--  Stores all system users (Admin, Technician, Researcher, Patient)
-- ============================================================
CREATE TABLE `users` (
  `id`            INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `full_name`     VARCHAR(120)     NOT NULL,
  `username`      VARCHAR(60)      NOT NULL,
  `password_hash` VARCHAR(255)     NOT NULL,
  `role`          ENUM('Admin','Technician','Researcher','Patient') NOT NULL DEFAULT 'Patient',
  `email`         VARCHAR(120)     DEFAULT NULL,
  `created_at`    TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_username` (`username`),
  UNIQUE KEY `uq_email`    (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: patients
--  Extended profile for users with role = 'Patient'
-- ============================================================
CREATE TABLE `patients` (
  `id`                INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `user_id`           INT UNSIGNED  NOT NULL,
  `date_of_birth`     DATE          DEFAULT NULL,
  `gender`            ENUM('Male','Female') DEFAULT NULL,
  `phone`             VARCHAR(30)   DEFAULT NULL,
  `address`           TEXT          DEFAULT NULL,
  `blood_group`       VARCHAR(10)   DEFAULT NULL,
  `emergency_contact` VARCHAR(120)  DEFAULT NULL,
  `emergency_phone`   VARCHAR(30)   DEFAULT NULL,
  `medical_notes`     TEXT          DEFAULT NULL,
  `created_at`        TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_patient_user` (`user_id`),
  CONSTRAINT `fk_patient_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: equipment
-- ============================================================
CREATE TABLE `equipment` (
  `id`               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `name`             VARCHAR(150)  NOT NULL,
  `category`         VARCHAR(80)   NOT NULL,
  `model`            VARCHAR(100)  DEFAULT NULL,
  `serial_number`    VARCHAR(100)  DEFAULT NULL,
  `location`         VARCHAR(100)  DEFAULT NULL,
  `status`           ENUM('Available','In Use','Maintenance','Retired') NOT NULL DEFAULT 'Available',
  `purchase_date`    DATE          DEFAULT NULL,
  `warranty_expiry`  DATE          DEFAULT NULL,
  `last_calibrated`  DATE          DEFAULT NULL,
  `next_calibration` DATE          DEFAULT NULL,
  `notes`            TEXT          DEFAULT NULL,
  `added_by`         INT UNSIGNED  DEFAULT NULL,
  `created_at`       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_equip_user` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: experiments
-- ============================================================
CREATE TABLE `experiments` (
  `id`            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `title`         VARCHAR(200)  NOT NULL,
  `description`   TEXT          DEFAULT NULL,
  `researcher_id` INT UNSIGNED  DEFAULT NULL,
  `start_date`    DATE          NOT NULL,
  `end_date`      DATE          DEFAULT NULL,
  `status`        ENUM('Ongoing','Completed','Paused','Cancelled') NOT NULL DEFAULT 'Ongoing',
  `results`       TEXT          DEFAULT NULL,
  `notes`         TEXT          DEFAULT NULL,
  `created_at`    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_exp_researcher` FOREIGN KEY (`researcher_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: experiment_equipment  (many-to-many link)
-- ============================================================
CREATE TABLE `experiment_equipment` (
  `experiment_id` INT UNSIGNED NOT NULL,
  `equipment_id`  INT UNSIGNED NOT NULL,
  PRIMARY KEY (`experiment_id`, `equipment_id`),
  CONSTRAINT `fk_ee_exp`   FOREIGN KEY (`experiment_id`) REFERENCES `experiments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ee_equip` FOREIGN KEY (`equipment_id`)  REFERENCES `equipment`   (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: lab_schedules
-- ============================================================
CREATE TABLE `lab_schedules` (
  `id`             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `title`          VARCHAR(200)  NOT NULL,
  `equipment_id`   INT UNSIGNED  DEFAULT NULL,
  `scheduled_date` DATE          NOT NULL,
  `start_time`     TIME          NOT NULL,
  `end_time`       TIME          NOT NULL,
  `purpose`        TEXT          DEFAULT NULL,
  `booked_by`      INT UNSIGNED  DEFAULT NULL,
  `status`         ENUM('Scheduled','Done','Cancelled') NOT NULL DEFAULT 'Scheduled',
  `notes`          TEXT          DEFAULT NULL,
  `created_at`     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_sched_equip` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sched_user`  FOREIGN KEY (`booked_by`)    REFERENCES `users`     (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: lab_tests  (catalog of available tests)
-- ============================================================
CREATE TABLE `lab_tests` (
  `id`           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `code`         VARCHAR(20)   NOT NULL,
  `name`         VARCHAR(150)  NOT NULL,
  `category`     VARCHAR(80)   NOT NULL,
  `description`  TEXT          DEFAULT NULL,
  `normal_range` VARCHAR(100)  DEFAULT NULL,
  `unit`         VARCHAR(40)   DEFAULT NULL,
  `turnaround`   VARCHAR(40)   DEFAULT NULL,
  `price`        DECIMAL(10,2) DEFAULT NULL,
  `is_active`    TINYINT(1)    NOT NULL DEFAULT 1,
  `created_at`   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_test_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: test_requests
-- ============================================================
CREATE TABLE `test_requests` (
  `id`           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `patient_id`   INT UNSIGNED  NOT NULL,
  `test_id`      INT UNSIGNED  NOT NULL,
  `requested_by` INT UNSIGNED  DEFAULT NULL,
  `request_date` DATE          NOT NULL,
  `sample_date`  DATE          DEFAULT NULL,
  `priority`     ENUM('Routine','Urgent','STAT') NOT NULL DEFAULT 'Routine',
  `status`       ENUM('Pending','Sample Collected','Processing','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  `notes`        TEXT          DEFAULT NULL,
  `created_at`   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tr_patient` FOREIGN KEY (`patient_id`)   REFERENCES `patients`  (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tr_test`    FOREIGN KEY (`test_id`)      REFERENCES `lab_tests` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_tr_reqby`   FOREIGN KEY (`requested_by`) REFERENCES `users`     (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: test_results
-- ============================================================
CREATE TABLE `test_results` (
  `id`             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `request_id`     INT UNSIGNED  NOT NULL,
  `result_value`   VARCHAR(200)  NOT NULL,
  `unit`           VARCHAR(40)   DEFAULT NULL,
  `normal_range`   VARCHAR(100)  DEFAULT NULL,
  `interpretation` ENUM('Normal','Abnormal Low','Abnormal High','Critical') NOT NULL DEFAULT 'Normal',
  `remarks`        TEXT          DEFAULT NULL,
  `performed_by`   INT UNSIGNED  DEFAULT NULL,
  `verified_by`    INT UNSIGNED  DEFAULT NULL,
  `result_date`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `is_released`    TINYINT(1)    NOT NULL DEFAULT 0,
  `released_at`    DATETIME      DEFAULT NULL,
  `created_at`     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_result_request` (`request_id`),
  CONSTRAINT `fk_res_request`  FOREIGN KEY (`request_id`)  REFERENCES `test_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_res_perf`     FOREIGN KEY (`performed_by`) REFERENCES `users`         (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_res_verif`    FOREIGN KEY (`verified_by`)  REFERENCES `users`         (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: appointments
-- ============================================================
CREATE TABLE `appointments` (
  `id`               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `patient_id`       INT UNSIGNED  NOT NULL,
  `appointment_date` DATE          NOT NULL,
  `appointment_time` TIME          NOT NULL,
  `purpose`          VARCHAR(200)  NOT NULL,
  `status`           ENUM('Scheduled','Confirmed','Completed','Cancelled','No Show') NOT NULL DEFAULT 'Scheduled',
  `notes`            TEXT          DEFAULT NULL,
  `created_by`       INT UNSIGNED  DEFAULT NULL,
  `created_at`       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_appt_patient`  FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_appt_created`  FOREIGN KEY (`created_by`) REFERENCES `users`    (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: audit_logs
-- ============================================================
CREATE TABLE `audit_logs` (
  `id`          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED  DEFAULT NULL,
  `user_name`   VARCHAR(120)  DEFAULT NULL,
  `action`      VARCHAR(50)   NOT NULL,
  `entity`      VARCHAR(80)   NOT NULL,
  `entity_id`   INT UNSIGNED  DEFAULT NULL,
  `description` TEXT          DEFAULT NULL,
  `ip_address`  VARCHAR(45)   DEFAULT NULL,
  `created_at`  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_user`   (`user_id`),
  KEY `idx_audit_action` (`action`),
  KEY `idx_audit_entity` (`entity`),
  KEY `idx_audit_date`   (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  TABLE: password_resets  (self-service password reset)
-- ============================================================
CREATE TABLE `password_resets` (
  `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED  NOT NULL,
  `token`      VARCHAR(100)  NOT NULL,
  `expires_at` DATETIME      NOT NULL,
  `used`       TINYINT(1)    NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reset_token` (`token`),
  CONSTRAINT `fk_reset_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
--  SEED DATA
-- ============================================================

-- ── Admin user  (password: password) ────────────────────────────────────
INSERT INTO `users` (`full_name`, `username`, `password_hash`, `role`, `email`) VALUES
('System Administrator', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', 'admin@tibebegihon.et');

-- ── Staff accounts ───────────────────────────────────────────────────────
-- All staff passwords: Staff@1234
INSERT INTO `users` (`full_name`, `username`, `password_hash`, `role`, `email`) VALUES
('Dr. Alem Tadesse',      'alem.tadesse',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Technician', 'alem.tadesse@tibebegihon.et'),
('Dr. Meron Haile',       'meron.haile',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Technician', 'meron.haile@tibebegihon.et'),
('Dr. Yonas Bekele',      'yonas.bekele',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Researcher', 'yonas.bekele@tibebegihon.et'),
('Dr. Tigist Alemu',      'tigist.alemu',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Researcher', 'tigist.alemu@tibebegihon.et'),
('Biruk Tesfaye',         'biruk.tesfaye',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Technician', 'biruk.tesfaye@tibebegihon.et');

-- ── Demo patient accounts ─────────────────────────────────────────────────
-- Patient passwords: Patient@1234
INSERT INTO `users` (`full_name`, `username`, `password_hash`, `role`, `email`) VALUES
('Abebe Girma',           'abebe.girma',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Patient', 'abebe.girma@gmail.com'),
('Selamawit Kebede',      'selam.kebede',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Patient', 'selam.kebede@gmail.com'),
('Dawit Mulugeta',        'dawit.mulugeta', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Patient', 'dawit.mulugeta@gmail.com'),
('Hiwot Tesfaye',         'hiwot.tesfaye',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Patient', 'hiwot.tesfaye@gmail.com'),
('Getachew Worku',        'getachew.worku', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Patient', 'getachew.worku@gmail.com');

-- ── Patient profiles ─────────────────────────────────────────────────────
INSERT INTO `patients` (`user_id`, `date_of_birth`, `gender`, `phone`, `address`, `blood_group`, `emergency_contact`, `emergency_phone`, `medical_notes`)
SELECT u.id, '1990-03-15', 'Male',   '+251911234567', 'Bahir Dar, Amhara', 'O+',  'Almaz Girma',    '+251922345678', 'Hypertension, on medication'
FROM users u WHERE u.username = 'abebe.girma';

INSERT INTO `patients` (`user_id`, `date_of_birth`, `gender`, `phone`, `address`, `blood_group`, `emergency_contact`, `emergency_phone`, `medical_notes`)
SELECT u.id, '1995-07-22', 'Female', '+251933456789', 'Bahir Dar, Amhara', 'A+',  'Kebede Haile',   '+251944567890', 'Diabetic — Type 2'
FROM users u WHERE u.username = 'selam.kebede';

INSERT INTO `patients` (`user_id`, `date_of_birth`, `gender`, `phone`, `address`, `blood_group`, `emergency_contact`, `emergency_phone`, `medical_notes`)
SELECT u.id, '1985-11-08', 'Male',   '+251955678901', 'Gondar, Amhara',    'B+',  'Tigist Mulugeta','+251966789012', 'No known allergies'
FROM users u WHERE u.username = 'dawit.mulugeta';

INSERT INTO `patients` (`user_id`, `date_of_birth`, `gender`, `phone`, `address`, `blood_group`, `emergency_contact`, `emergency_phone`, `medical_notes`)
SELECT u.id, '2000-01-30', 'Female', '+251977890123', 'Bahir Dar, Amhara', 'AB+', 'Tesfaye Alemu',  '+251988901234', 'Asthma — uses inhaler'
FROM users u WHERE u.username = 'hiwot.tesfaye';

INSERT INTO `patients` (`user_id`, `date_of_birth`, `gender`, `phone`, `address`, `blood_group`, `emergency_contact`, `emergency_phone`, `medical_notes`)
SELECT u.id, '1978-05-19', 'Male',   '+251999012345', 'Debre Markos',      'O-',  'Worku Tadesse',  '+251910123456', 'Previous malaria history'
FROM users u WHERE u.username = 'getachew.worku';

-- ============================================================
--  LAB TESTS CATALOG
-- ============================================================
INSERT INTO `lab_tests` (`code`, `name`, `category`, `description`, `normal_range`, `unit`, `turnaround`, `price`) VALUES
-- Hematology
('CBC',    'Complete Blood Count',              'Hematology',    'Measures red cells, white cells, platelets and hemoglobin',  'RBC: 4.5-5.5 M/uL',    'M/uL',   '2 hours',  150.00),
('ESR',    'Erythrocyte Sedimentation Rate',    'Hematology',    'Measures inflammation marker',                               '0-20 mm/hr',            'mm/hr',  '1 hour',    80.00),
('BT',     'Bleeding Time',                     'Hematology',    'Time for bleeding to stop after a small cut',                '2-7 minutes',           'min',    '30 min',    60.00),
('CT',     'Clotting Time',                     'Hematology',    'Time for blood to clot',                                     '5-11 minutes',          'min',    '30 min',    60.00),
('PT',     'Prothrombin Time',                  'Hematology',    'Measures clotting pathway',                                  '11-13.5 seconds',       'sec',    '2 hours',  100.00),
-- Blood Chemistry
('FBS',    'Fasting Blood Sugar',               'Blood Chemistry','Glucose level after 8-hour fast',                           '70-100 mg/dL',          'mg/dL',  '1 hour',   100.00),
('RBS',    'Random Blood Sugar',                'Blood Chemistry','Glucose level at any time',                                 '<200 mg/dL',            'mg/dL',  '30 min',    80.00),
('HBA1C',  'Glycated Hemoglobin (HbA1c)',       'Blood Chemistry','3-month average blood sugar control',                       '<5.7%',                 '%',      '2 hours',  250.00),
('LIPID',  'Lipid Profile',                     'Blood Chemistry','Total cholesterol, LDL, HDL, triglycerides',                'Total <200 mg/dL',      'mg/dL',  '2 hours',  300.00),
('LFT',    'Liver Function Test',               'Blood Chemistry','ALT, AST, ALP, bilirubin, albumin',                         'ALT: 7-56 U/L',         'U/L',    '3 hours',  350.00),
('KFT',    'Kidney Function Test',              'Blood Chemistry','Creatinine, BUN, uric acid, electrolytes',                  'Creatinine: 0.6-1.2',   'mg/dL',  '3 hours',  350.00),
('TFT',    'Thyroid Function Test',             'Blood Chemistry','TSH, T3, T4 levels',                                        'TSH: 0.4-4.0 mIU/L',    'mIU/L',  '4 hours',  400.00),
('CRP',    'C-Reactive Protein',                'Blood Chemistry','Acute inflammation marker',                                 '<10 mg/L',              'mg/L',   '2 hours',  200.00),
('UREA',   'Blood Urea Nitrogen',               'Blood Chemistry','Kidney waste product',                                      '7-20 mg/dL',            'mg/dL',  '2 hours',  120.00),
-- Urinalysis
('UA',     'Urinalysis (Complete)',             'Urinalysis',    'Physical, chemical and microscopic urine exam',              'See report',            '',       '1 hour',    80.00),
('UC',     'Urine Culture & Sensitivity',       'Urinalysis',    'Identifies bacteria in urine and antibiotic sensitivity',    'No growth',             '',       '48 hours', 250.00),
('UPR',    'Urine Protein',                     'Urinalysis',    'Protein level in urine',                                     '<150 mg/day',           'mg/day', '2 hours',  100.00),
-- Microbiology
('BC',     'Blood Culture',                     'Microbiology',  'Detects bacteria or fungi in blood',                         'No growth',             '',       '5 days',   400.00),
('MP',     'Malaria Parasite Test',             'Microbiology',  'Detects malaria parasites in blood smear',                   'Negative',              '',       '1 hour',   100.00),
('AFB',    'AFB Smear (TB)',                    'Microbiology',  'Acid-fast bacilli smear for tuberculosis',                   'Negative',              '',       '2 hours',  150.00),
('STOOL',  'Stool Examination',                 'Microbiology',  'Ova, cysts, parasites and occult blood',                     'No ova/cysts',          '',       '2 hours',  100.00),
-- Serology / Immunology
('HIV',    'HIV 1 & 2 Antibody Test',           'Serology',      'Detects HIV antibodies',                                     'Non-reactive',          '',       '1 hour',   150.00),
('HBSAG',  'Hepatitis B Surface Antigen',       'Serology',      'Detects active Hepatitis B infection',                       'Non-reactive',          '',       '1 hour',   150.00),
('HCVAB',  'Hepatitis C Antibody',              'Serology',      'Detects Hepatitis C antibodies',                             'Non-reactive',          '',       '1 hour',   150.00),
('WIDAL',  'Widal Test (Typhoid)',              'Serology',      'Detects Salmonella typhi antibodies',                        'Titer <1:80',           '',       '2 hours',  120.00),
('VDRL',   'VDRL (Syphilis)',                   'Serology',      'Detects syphilis antibodies',                                'Non-reactive',          '',       '1 hour',   120.00),
('ASOT',   'ASO Titre',                         'Serology',      'Detects streptococcal infection',                            '<200 IU/mL',            'IU/mL',  '2 hours',  180.00),
-- Hormones
('BHCG',   'Beta-HCG (Pregnancy Test)',         'Hormones',      'Detects pregnancy hormone',                                  'Non-pregnant: <5 mIU/mL','mIU/mL','1 hour',  120.00),
('BGRHF',  'Blood Group & Rh Factor',           'Hematology',    'Determines ABO blood group and Rh factor',                   'A/B/AB/O, Rh+/-',       '',       '1 hour',    80.00),
('PSA',    'Prostate Specific Antigen',         'Hormones',      'Prostate cancer screening marker',                           '<4.0 ng/mL',            'ng/mL',  '3 hours',  350.00),
('TSH',    'Thyroid Stimulating Hormone',       'Hormones',      'Pituitary hormone controlling thyroid',                      '0.4-4.0 mIU/L',         'mIU/L',  '3 hours',  280.00),
-- Cardiac
('TROP',   'Troponin I (Cardiac)',              'Cardiac',       'Heart muscle damage marker',                                 '<0.04 ng/mL',           'ng/mL',  '1 hour',   400.00),
('CK',     'Creatine Kinase (CK-MB)',           'Cardiac',       'Cardiac enzyme for heart attack diagnosis',                  '<25 U/L',               'U/L',    '2 hours',  300.00),
-- Vitamins & Minerals
('VD',     'Vitamin D (25-OH)',                 'Vitamins',      'Vitamin D deficiency screening',                             '30-100 ng/mL',          'ng/mL',  '4 hours',  450.00),
('B12',    'Vitamin B12',                       'Vitamins',      'Cobalamin level',                                            '200-900 pg/mL',         'pg/mL',  '4 hours',  350.00),
('FERR',   'Serum Ferritin',                    'Vitamins',      'Iron storage protein',                                       'M: 12-300 ng/mL',       'ng/mL',  '3 hours',  280.00);

-- ============================================================
--  EQUIPMENT DATA
-- ============================================================
INSERT INTO `equipment` (`name`, `category`, `model`, `serial_number`, `location`, `status`, `purchase_date`, `warranty_expiry`, `last_calibrated`, `next_calibration`, `notes`, `added_by`)
SELECT
  'Hematology Analyzer',        'Analyzer',         'Sysmex XN-1000',    'SYS-XN-2021-001', 'Hematology Lab',       'Available',   '2021-03-10', '2026-03-10', '2025-10-01', '2026-04-01', 'Automated CBC analyzer — 5-part differential', u.id
FROM users u WHERE u.username = 'admin';

INSERT INTO `equipment` (`name`, `category`, `model`, `serial_number`, `location`, `status`, `purchase_date`, `warranty_expiry`, `last_calibrated`, `next_calibration`, `notes`, `added_by`)
SELECT
  'Chemistry Analyzer',         'Analyzer',         'Mindray BS-480',    'MND-BS-2020-002', 'Biochemistry Lab',     'Available',   '2020-06-15', '2025-06-15', '2025-09-15', '2026-03-15', 'Fully automated biochemistry analyzer', u.id
FROM users u WHERE u.username = 'admin';

INSERT INTO `equipment` (`name`, `category`, `model`, `serial_number`, `location`, `status`, `purchase_date`, `warranty_expiry`, `last_calibrated`, `next_calibration`, `notes`, `added_by`)
SELECT
  'Binocular Microscope',       'Microscope',       'Olympus CX23',      'OLY-CX23-2019-003','Microbiology Lab',    'Available',   '2019-01-20', '2024-01-20', '2025-08-01', '2026-02-01', 'Used for blood smear and stool examination', u.id
FROM users u WHERE u.username = 'admin';

INSERT INTO `equipment` (`name`, `category`, `model`, `serial_number`, `location`, `status`, `purchase_date`, `warranty_expiry`, `last_calibrated`, `next_calibration`, `notes`, `added_by`)
SELECT
  'Centrifuge',                 'Centrifuge',       'Eppendorf 5810R',   'EPP-5810-2022-004','Sample Processing',   'Available',   '2022-04-05', '2027-04-05', '2025-10-05', '2026-04-05', 'Refrigerated centrifuge — 15,000 RPM max', u.id
FROM users u WHERE u.username = 'admin';

INSERT INTO `equipment` (`name`, `category`, `model`, `serial_number`, `location`, `status`, `purchase_date`, `warranty_expiry`, `last_calibrated`, `next_calibration`, `notes`, `added_by`)
SELECT
  'Autoclave Sterilizer',       'Sterilization',    'Tuttnauer 2540M',   'TUT-2540-2021-005','Sterilization Room',  'Available',   '2021-09-12', '2026-09-12', '2025-09-12', '2026-03-12', 'Steam sterilization — 134°C cycle', u.id
FROM users u WHERE u.username = 'admin';

INSERT INTO `equipment` (`name`, `category`, `model`, `serial_number`, `location`, `status`, `purchase_date`, `warranty_expiry`, `last_calibrated`, `next_calibration`, `notes`, `added_by`)
SELECT
  'ELISA Reader',               'Immunology',       'BioTek ELx800',     'BTK-ELX-2022-006', 'Serology Lab',        'Available',   '2022-02-18', '2027-02-18', '2025-11-01', '2026-05-01', 'Microplate reader for HIV, HBsAg, HCV tests', u.id
FROM users u WHERE u.username = 'admin';

INSERT INTO `equipment` (`name`, `category`, `model`, `serial_number`, `location`, `status`, `purchase_date`, `warranty_expiry`, `last_calibrated`, `next_calibration`, `notes`, `added_by`)
SELECT
  'PCR Thermocycler',           'Molecular',        'Bio-Rad T100',      'BRD-T100-2023-007','Molecular Lab',       'Available',   '2023-05-30', '2028-05-30', '2025-11-30', '2026-05-30', 'Used for TB and COVID-19 PCR testing', u.id
FROM users u WHERE u.username = 'admin';

INSERT INTO `equipment` (`name`, `category`, `model`, `serial_number`, `location`, `status`, `purchase_date`, `warranty_expiry`, `last_calibrated`, `next_calibration`, `notes`, `added_by`)
SELECT
  'Urine Analyzer',             'Analyzer',         'Dirui H-800',       'DIR-H800-2022-008','Urinalysis Lab',      'Available',   '2022-07-14', '2027-07-14', '2025-10-14', '2026-04-14', 'Automated urine chemistry and sediment analyzer', u.id
FROM users u WHERE u.username = 'admin';

INSERT INTO `equipment` (`name`, `category`, `model`, `serial_number`, `location`, `status`, `purchase_date`, `warranty_expiry`, `last_calibrated`, `next_calibration`, `notes`, `added_by`)
SELECT
  'Refrigerator (Lab Grade)',   'Storage',          'Haier HYC-390',     'HAI-HYC-2021-009','Sample Storage',      'Available',   '2021-11-01', '2026-11-01', '2025-11-01', '2026-05-01', '2-8°C storage for reagents and samples', u.id
FROM users u WHERE u.username = 'admin';

INSERT INTO `equipment` (`name`, `category`, `model`, `serial_number`, `location`, `status`, `purchase_date`, `warranty_expiry`, `last_calibrated`, `next_calibration`, `notes`, `added_by`)
SELECT
  'Coagulation Analyzer',       'Analyzer',         'Stago STA-R Max',   'STG-STA-2023-010','Hematology Lab',      'In Use',      '2023-01-25', '2028-01-25', '2025-10-25', '2026-04-25', 'PT, APTT, fibrinogen testing', u.id
FROM users u WHERE u.username = 'admin';

INSERT INTO `equipment` (`name`, `category`, `model`, `serial_number`, `location`, `status`, `purchase_date`, `warranty_expiry`, `last_calibrated`, `next_calibration`, `notes`, `added_by`)
SELECT
  'Spectrophotometer',          'Analyzer',         'Shimadzu UV-1800',  'SHM-UV-2020-011','Biochemistry Lab',    'Available',   '2020-08-10', '2025-08-10', '2025-08-10', '2026-02-10', 'UV-Vis spectrophotometer for manual assays', u.id
FROM users u WHERE u.username = 'admin';

INSERT INTO `equipment` (`name`, `category`, `model`, `serial_number`, `location`, `status`, `purchase_date`, `warranty_expiry`, `last_calibrated`, `next_calibration`, `notes`, `added_by`)
SELECT
  'Incubator',                  'Microbiology',     'Memmert IN55',      'MEM-IN55-2021-012','Microbiology Lab',   'Available',   '2021-04-20', '2026-04-20', '2025-10-20', '2026-04-20', '37°C incubator for culture plates', u.id
FROM users u WHERE u.username = 'admin';

-- ============================================================
--  EXPERIMENTS DATA
-- ============================================================
INSERT INTO `experiments` (`title`, `description`, `researcher_id`, `start_date`, `end_date`, `status`, `results`, `notes`)
SELECT
  'Prevalence of Malaria in Bahir Dar Region',
  'A cross-sectional study to determine the prevalence of Plasmodium falciparum and P. vivax malaria among febrile patients attending Tibebe Ghion Hospital outpatient department.',
  u.id, '2025-01-15', '2025-07-15', 'Ongoing',
  NULL,
  'Blood smears collected from 500 febrile patients. Giemsa staining protocol in use.'
FROM users u WHERE u.username = 'yonas.bekele';

INSERT INTO `experiments` (`title`, `description`, `researcher_id`, `start_date`, `end_date`, `status`, `results`, `notes`)
SELECT
  'Antibiotic Resistance Patterns in UTI Isolates',
  'Evaluation of antimicrobial susceptibility patterns of Escherichia coli and Klebsiella pneumoniae isolated from urinary tract infection patients.',
  u.id, '2024-09-01', '2025-03-31', 'Completed',
  'E. coli showed 78% resistance to ampicillin and 45% resistance to trimethoprim-sulfamethoxazole. Nitrofurantoin remained effective in 92% of isolates.',
  'Disk diffusion method (Kirby-Bauer) used. CLSI 2024 breakpoints applied.'
FROM users u WHERE u.username = 'tigist.alemu';

INSERT INTO `experiments` (`title`, `description`, `researcher_id`, `start_date`, `end_date`, `status`, `results`, `notes`)
SELECT
  'HbA1c Correlation with Diabetic Complications',
  'Retrospective study examining the correlation between HbA1c levels and the incidence of diabetic nephropathy and retinopathy in Type 2 diabetic patients.',
  u.id, '2025-02-01', '2025-12-31', 'Ongoing',
  NULL,
  'Patient records from 2022-2024 being reviewed. Ethics approval obtained (Ref: BDU-IRB-2025-014).'
FROM users u WHERE u.username = 'yonas.bekele';

INSERT INTO `experiments` (`title`, `description`, `researcher_id`, `start_date`, `end_date`, `status`, `results`, `notes`)
SELECT
  'Hepatitis B Seroprevalence Among Blood Donors',
  'Determination of HBsAg seroprevalence among voluntary blood donors at Tibebe Ghion Hospital Blood Bank.',
  u.id, '2024-06-01', '2024-12-31', 'Completed',
  'HBsAg seroprevalence was 4.2% (21/500 donors). Higher prevalence observed in male donors aged 18-25.',
  'ELISA method used for all samples. Reactive samples confirmed by neutralization test.'
FROM users u WHERE u.username = 'tigist.alemu';

INSERT INTO `experiments` (`title`, `description`, `researcher_id`, `start_date`, `end_date`, `status`, `results`, `notes`)
SELECT
  'Thyroid Disorder Screening in Pregnant Women',
  'Screening for hypothyroidism and hyperthyroidism using TSH and free T4 levels in pregnant women attending antenatal care.',
  u.id, '2025-03-01', NULL, 'Ongoing',
  NULL,
  'Target enrollment: 300 pregnant women in first trimester. Collaboration with Obstetrics department.'
FROM users u WHERE u.username = 'yonas.bekele';

-- Link experiments to equipment
INSERT INTO `experiment_equipment` (`experiment_id`, `equipment_id`)
SELECT e.id, eq.id FROM experiments e, equipment eq
WHERE e.title LIKE '%Malaria%' AND eq.name LIKE '%Microscope%';

INSERT INTO `experiment_equipment` (`experiment_id`, `equipment_id`)
SELECT e.id, eq.id FROM experiments e, equipment eq
WHERE e.title LIKE '%Antibiotic%' AND eq.name LIKE '%Incubator%';

INSERT INTO `experiment_equipment` (`experiment_id`, `equipment_id`)
SELECT e.id, eq.id FROM experiments e, equipment eq
WHERE e.title LIKE '%HbA1c%' AND eq.name LIKE '%Chemistry Analyzer%';

INSERT INTO `experiment_equipment` (`experiment_id`, `equipment_id`)
SELECT e.id, eq.id FROM experiments e, equipment eq
WHERE e.title LIKE '%Hepatitis%' AND eq.name LIKE '%ELISA%';

INSERT INTO `experiment_equipment` (`experiment_id`, `equipment_id`)
SELECT e.id, eq.id FROM experiments e, equipment eq
WHERE e.title LIKE '%Thyroid%' AND eq.name LIKE '%Chemistry Analyzer%';

-- ============================================================
--  LAB SCHEDULES DATA
-- ============================================================
INSERT INTO `lab_schedules` (`title`, `equipment_id`, `scheduled_date`, `start_time`, `end_time`, `purpose`, `booked_by`, `status`, `notes`)
SELECT
  'Malaria Study — Blood Smear Session',
  eq.id, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '08:00:00', '12:00:00',
  'Giemsa staining and microscopy for malaria prevalence study',
  u.id, 'Scheduled', 'Morning session — 50 samples'
FROM equipment eq, users u
WHERE eq.name LIKE '%Microscope%' AND u.username = 'yonas.bekele';

INSERT INTO `lab_schedules` (`title`, `equipment_id`, `scheduled_date`, `start_time`, `end_time`, `purpose`, `booked_by`, `status`, `notes`)
SELECT
  'CBC Batch Processing',
  eq.id, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '07:30:00', '11:30:00',
  'Routine CBC processing for inpatient ward',
  u.id, 'Scheduled', 'Approximately 80 samples expected'
FROM equipment eq, users u
WHERE eq.name LIKE '%Hematology Analyzer%' AND u.username = 'alem.tadesse';

INSERT INTO `lab_schedules` (`title`, `equipment_id`, `scheduled_date`, `start_time`, `end_time`, `purpose`, `booked_by`, `status`, `notes`)
SELECT
  'Biochemistry Panel — Outpatient',
  eq.id, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '08:00:00', '14:00:00',
  'LFT, KFT, Lipid profile for outpatient clinic',
  u.id, 'Scheduled', 'Fasting samples only'
FROM equipment eq, users u
WHERE eq.name LIKE '%Chemistry Analyzer%' AND u.username = 'meron.haile';

INSERT INTO `lab_schedules` (`title`, `equipment_id`, `scheduled_date`, `start_time`, `end_time`, `purpose`, `booked_by`, `status`, `notes`)
SELECT
  'Thyroid Study — TSH Analysis',
  eq.id, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '09:00:00', '13:00:00',
  'TSH and free T4 analysis for thyroid disorder study',
  u.id, 'Scheduled', 'First trimester antenatal samples'
FROM equipment eq, users u
WHERE eq.name LIKE '%Chemistry Analyzer%' AND u.username = 'yonas.bekele';

INSERT INTO `lab_schedules` (`title`, `equipment_id`, `scheduled_date`, `start_time`, `end_time`, `purpose`, `booked_by`, `status`, `notes`)
SELECT
  'Equipment Calibration — Hematology',
  eq.id, DATE_ADD(CURDATE(), INTERVAL 5 DAY), '06:30:00', '08:00:00',
  'Monthly calibration and QC run',
  u.id, 'Scheduled', 'Use Sysmex calibration kit lot #2025-Q4'
FROM equipment eq, users u
WHERE eq.name LIKE '%Hematology Analyzer%' AND u.username = 'biruk.tesfaye';

-- ============================================================
--  TEST REQUESTS & RESULTS (Demo Data)
-- ============================================================

-- Test requests for Abebe Girma
INSERT INTO `test_requests` (`patient_id`, `test_id`, `requested_by`, `request_date`, `priority`, `status`, `notes`)
SELECT p.id, lt.id, u.id, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'Routine', 'Completed', 'Annual checkup'
FROM patients p
JOIN users pu ON pu.id = p.user_id AND pu.username = 'abebe.girma'
JOIN lab_tests lt ON lt.code = 'CBC'
JOIN users u ON u.username = 'alem.tadesse';

INSERT INTO `test_requests` (`patient_id`, `test_id`, `requested_by`, `request_date`, `priority`, `status`, `notes`)
SELECT p.id, lt.id, u.id, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'Routine', 'Completed', 'Hypertension monitoring'
FROM patients p
JOIN users pu ON pu.id = p.user_id AND pu.username = 'abebe.girma'
JOIN lab_tests lt ON lt.code = 'KFT'
JOIN users u ON u.username = 'alem.tadesse';

INSERT INTO `test_requests` (`patient_id`, `test_id`, `requested_by`, `request_date`, `priority`, `status`, `notes`)
SELECT p.id, lt.id, u.id, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Urgent', 'Processing', 'Chest pain — rule out cardiac event'
FROM patients p
JOIN users pu ON pu.id = p.user_id AND pu.username = 'abebe.girma'
JOIN lab_tests lt ON lt.code = 'TROP'
JOIN users u ON u.username = 'meron.haile';

-- Test requests for Selamawit Kebede (diabetic)
INSERT INTO `test_requests` (`patient_id`, `test_id`, `requested_by`, `request_date`, `priority`, `status`, `notes`)
SELECT p.id, lt.id, u.id, DATE_SUB(CURDATE(), INTERVAL 7 DAY), 'Routine', 'Completed', 'Diabetes monitoring'
FROM patients p
JOIN users pu ON pu.id = p.user_id AND pu.username = 'selam.kebede'
JOIN lab_tests lt ON lt.code = 'HBA1C'
JOIN users u ON u.username = 'meron.haile';

INSERT INTO `test_requests` (`patient_id`, `test_id`, `requested_by`, `request_date`, `priority`, `status`, `notes`)
SELECT p.id, lt.id, u.id, DATE_SUB(CURDATE(), INTERVAL 7 DAY), 'Routine', 'Completed', 'Diabetes monitoring'
FROM patients p
JOIN users pu ON pu.id = p.user_id AND pu.username = 'selam.kebede'
JOIN lab_tests lt ON lt.code = 'FBS'
JOIN users u ON u.username = 'meron.haile';

INSERT INTO `test_requests` (`patient_id`, `test_id`, `requested_by`, `request_date`, `priority`, `status`, `notes`)
SELECT p.id, lt.id, u.id, CURDATE(), 'Routine', 'Pending', 'Routine kidney function check'
FROM patients p
JOIN users pu ON pu.id = p.user_id AND pu.username = 'selam.kebede'
JOIN lab_tests lt ON lt.code = 'KFT'
JOIN users u ON u.username = 'alem.tadesse';

-- Test requests for Dawit Mulugeta
INSERT INTO `test_requests` (`patient_id`, `test_id`, `requested_by`, `request_date`, `priority`, `status`, `notes`)
SELECT p.id, lt.id, u.id, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Urgent', 'Sample Collected', 'Fever — rule out malaria'
FROM patients p
JOIN users pu ON pu.id = p.user_id AND pu.username = 'dawit.mulugeta'
JOIN lab_tests lt ON lt.code = 'MP'
JOIN users u ON u.username = 'biruk.tesfaye';

INSERT INTO `test_requests` (`patient_id`, `test_id`, `requested_by`, `request_date`, `priority`, `status`, `notes`)
SELECT p.id, lt.id, u.id, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Routine', 'Pending', 'General health screening'
FROM patients p
JOIN users pu ON pu.id = p.user_id AND pu.username = 'dawit.mulugeta'
JOIN lab_tests lt ON lt.code = 'LIPID'
JOIN users u ON u.username = 'biruk.tesfaye';

-- Test requests for Hiwot Tesfaye
INSERT INTO `test_requests` (`patient_id`, `test_id`, `requested_by`, `request_date`, `priority`, `status`, `notes`)
SELECT p.id, lt.id, u.id, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Routine', 'Pending', 'Pregnancy confirmation'
FROM patients p
JOIN users pu ON pu.id = p.user_id AND pu.username = 'hiwot.tesfaye'
JOIN lab_tests lt ON lt.code = 'BHCG'
JOIN users u ON u.username = 'alem.tadesse';

-- Test requests for Getachew Worku
INSERT INTO `test_requests` (`patient_id`, `test_id`, `requested_by`, `request_date`, `priority`, `status`, `notes`)
SELECT p.id, lt.id, u.id, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'STAT', 'Completed', 'Suspected typhoid fever'
FROM patients p
JOIN users pu ON pu.id = p.user_id AND pu.username = 'getachew.worku'
JOIN lab_tests lt ON lt.code = 'WIDAL'
JOIN users u ON u.username = 'meron.haile';

-- ============================================================
--  TEST RESULTS (for completed requests)
-- ============================================================

-- CBC result for Abebe Girma — Normal
INSERT INTO `test_results` (`request_id`, `result_value`, `unit`, `normal_range`, `interpretation`, `remarks`, `performed_by`, `result_date`, `is_released`, `released_at`)
SELECT tr.id, '4.8', 'M/uL', '4.5-5.5 M/uL', 'Normal', 'All parameters within normal limits. No abnormalities detected.', u.id, DATE_SUB(NOW(), INTERVAL 4 DAY), 1, DATE_SUB(NOW(), INTERVAL 4 DAY)
FROM test_requests tr
JOIN patients p ON p.id = tr.patient_id
JOIN users pu ON pu.id = p.user_id AND pu.username = 'abebe.girma'
JOIN lab_tests lt ON lt.id = tr.test_id AND lt.code = 'CBC'
JOIN users u ON u.username = 'alem.tadesse'
LIMIT 1;

-- KFT result for Abebe Girma — Normal
INSERT INTO `test_results` (`request_id`, `result_value`, `unit`, `normal_range`, `interpretation`, `remarks`, `performed_by`, `result_date`, `is_released`, `released_at`)
SELECT tr.id, '0.9', 'mg/dL', '0.6-1.2 mg/dL', 'Normal', 'Creatinine normal. BUN 14 mg/dL. Kidney function satisfactory.', u.id, DATE_SUB(NOW(), INTERVAL 4 DAY), 1, DATE_SUB(NOW(), INTERVAL 4 DAY)
FROM test_requests tr
JOIN patients p ON p.id = tr.patient_id
JOIN users pu ON pu.id = p.user_id AND pu.username = 'abebe.girma'
JOIN lab_tests lt ON lt.id = tr.test_id AND lt.code = 'KFT'
JOIN users u ON u.username = 'alem.tadesse'
LIMIT 1;

-- HbA1c result for Selamawit Kebede — Abnormal High (diabetic)
INSERT INTO `test_results` (`request_id`, `result_value`, `unit`, `normal_range`, `interpretation`, `remarks`, `performed_by`, `result_date`, `is_released`, `released_at`)
SELECT tr.id, '8.2', '%', '<5.7% (Normal), 5.7-6.4% (Pre-diabetic), ≥6.5% (Diabetic)', 'Abnormal High', 'HbA1c elevated at 8.2% indicating poor glycemic control over past 3 months. Recommend medication review and dietary counseling.', u.id, DATE_SUB(NOW(), INTERVAL 6 DAY), 1, DATE_SUB(NOW(), INTERVAL 6 DAY)
FROM test_requests tr
JOIN patients p ON p.id = tr.patient_id
JOIN users pu ON pu.id = p.user_id AND pu.username = 'selam.kebede'
JOIN lab_tests lt ON lt.id = tr.test_id AND lt.code = 'HBA1C'
JOIN users u ON u.username = 'meron.haile'
LIMIT 1;

-- FBS result for Selamawit Kebede — Abnormal High
INSERT INTO `test_results` (`request_id`, `result_value`, `unit`, `normal_range`, `interpretation`, `remarks`, `performed_by`, `result_date`, `is_released`, `released_at`)
SELECT tr.id, '186', 'mg/dL', '70-100 mg/dL', 'Abnormal High', 'Fasting blood glucose significantly elevated. Patient confirmed 10-hour fast. Consistent with poorly controlled Type 2 diabetes.', u.id, DATE_SUB(NOW(), INTERVAL 6 DAY), 1, DATE_SUB(NOW(), INTERVAL 6 DAY)
FROM test_requests tr
JOIN patients p ON p.id = tr.patient_id
JOIN users pu ON pu.id = p.user_id AND pu.username = 'selam.kebede'
JOIN lab_tests lt ON lt.id = tr.test_id AND lt.code = 'FBS'
JOIN users u ON u.username = 'meron.haile'
LIMIT 1;

-- Widal result for Getachew Worku — Positive
INSERT INTO `test_results` (`request_id`, `result_value`, `unit`, `normal_range`, `interpretation`, `remarks`, `performed_by`, `result_date`, `is_released`, `released_at`)
SELECT tr.id, '1:320', '', 'Titer <1:80 (Negative)', 'Abnormal High', 'Widal test positive at 1:320 for S. typhi O antigen. Consistent with active typhoid fever. Recommend ciprofloxacin therapy.', u.id, DATE_SUB(NOW(), INTERVAL 3 DAY), 1, DATE_SUB(NOW(), INTERVAL 3 DAY)
FROM test_requests tr
JOIN patients p ON p.id = tr.patient_id
JOIN users pu ON pu.id = p.user_id AND pu.username = 'getachew.worku'
JOIN lab_tests lt ON lt.id = tr.test_id AND lt.code = 'WIDAL'
JOIN users u ON u.username = 'meron.haile'
LIMIT 1;

-- Update completed test request statuses
UPDATE test_requests tr
JOIN test_results res ON res.request_id = tr.id AND res.is_released = 1
SET tr.status = 'Completed'
WHERE tr.status != 'Completed';

-- ============================================================
--  APPOINTMENTS DATA
-- ============================================================
INSERT INTO `appointments` (`patient_id`, `appointment_date`, `appointment_time`, `purpose`, `status`, `notes`, `created_by`)
SELECT p.id, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '09:00:00', 'Blood Collection — CBC & KFT', 'Scheduled', 'Fasting required. Patient advised to arrive 15 minutes early.', u.id
FROM patients p JOIN users pu ON pu.id = p.user_id AND pu.username = 'abebe.girma'
JOIN users u ON u.username = 'alem.tadesse';

INSERT INTO `appointments` (`patient_id`, `appointment_date`, `appointment_time`, `purpose`, `status`, `notes`, `created_by`)
SELECT p.id, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '10:30:00', 'Diabetes Follow-up — HbA1c & FBS', 'Scheduled', '8-hour fast required. Bring previous results.', u.id
FROM patients p JOIN users pu ON pu.id = p.user_id AND pu.username = 'selam.kebede'
JOIN users u ON u.username = 'meron.haile';

INSERT INTO `appointments` (`patient_id`, `appointment_date`, `appointment_time`, `purpose`, `status`, `notes`, `created_by`)
SELECT p.id, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '08:00:00', 'Malaria Test Follow-up', 'Scheduled', 'Repeat blood smear if fever persists.', u.id
FROM patients p JOIN users pu ON pu.id = p.user_id AND pu.username = 'dawit.mulugeta'
JOIN users u ON u.username = 'biruk.tesfaye';

INSERT INTO `appointments` (`patient_id`, `appointment_date`, `appointment_time`, `purpose`, `status`, `notes`, `created_by`)
SELECT p.id, DATE_ADD(CURDATE(), INTERVAL 5 DAY), '11:00:00', 'Antenatal Screening — Beta-HCG & Blood Group', 'Scheduled', 'First antenatal visit. Bring ID card.', u.id
FROM patients p JOIN users pu ON pu.id = p.user_id AND pu.username = 'hiwot.tesfaye'
JOIN users u ON u.username = 'alem.tadesse';

INSERT INTO `appointments` (`patient_id`, `appointment_date`, `appointment_time`, `purpose`, `status`, `notes`, `created_by`)
SELECT p.id, DATE_SUB(CURDATE(), INTERVAL 3 DAY), '09:30:00', 'Typhoid Treatment Follow-up', 'Completed', 'Post-treatment Widal test. Patient recovering well.', u.id
FROM patients p JOIN users pu ON pu.id = p.user_id AND pu.username = 'getachew.worku'
JOIN users u ON u.username = 'meron.haile';

-- ============================================================
--  AUDIT LOG SEED (initial system events)
-- ============================================================
INSERT INTO `audit_logs` (`user_id`, `user_name`, `action`, `entity`, `entity_id`, `description`, `ip_address`)
SELECT u.id, u.full_name, 'login', 'users', u.id, 'System Administrator logged in — initial setup', '127.0.0.1'
FROM users u WHERE u.username = 'admin';

INSERT INTO `audit_logs` (`user_id`, `user_name`, `action`, `entity`, `entity_id`, `description`, `ip_address`)
SELECT u.id, u.full_name, 'create', 'users', u.id, CONCAT('Staff account created: ', u.full_name), '127.0.0.1'
FROM users u WHERE u.role IN ('Technician','Researcher');

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
--  DONE
--  Default Credentials:
--  Admin:      username=admin          password=password
--  Technician: username=alem.tadesse   password=password
--  Technician: username=meron.haile    password=password
--  Technician: username=biruk.tesfaye  password=password
--  Researcher: username=yonas.bekele   password=password
--  Researcher: username=tigist.alemu   password=password
--  Patient:    username=abebe.girma    password=password
--  Patient:    username=selam.kebede   password=password
--  Patient:    username=dawit.mulugeta password=password
--  Patient:    username=hiwot.tesfaye  password=password
--  Patient:    username=getachew.worku password=password
--
--  NOTE: All passwords above use the bcrypt hash of "password"
--        ($2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi)
--        Change all passwords after first login!
-- ============================================================
