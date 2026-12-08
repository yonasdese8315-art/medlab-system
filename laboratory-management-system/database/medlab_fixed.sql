
-- =============================================================================
-- MedLab - Laboratory Management System
-- Tibebe Ghion Specialized Hospital, Bahir Dar, Ethiopia
-- Database: lab_db
-- Version: 2.0 (Fixed & Complete)
-- Generated: 2026-05-01
-- Description: Master SQL file for MedLab PHP application.
--              Contains schema, constraints, indexes, and seed data.
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- -----------------------------------------------------------------------------
-- Create & select database
-- -----------------------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS `lab_db`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `lab_db`;

-- =============================================================================
-- DROP TABLES (reverse FK order)
-- =============================================================================
DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `password_reset_tokens`;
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

-- =============================================================================
-- TABLE: users
-- =============================================================================
CREATE TABLE `users` (
  `id`            INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `full_name`     VARCHAR(120)     NOT NULL,
  `username`      VARCHAR(60)      NOT NULL,
  `password_hash` VARCHAR(255)     NOT NULL,
  `email`         VARCHAR(120)     DEFAULT NULL,
  `role`          ENUM('Admin','Technician','Researcher','Patient','Doctor')
                                   NOT NULL DEFAULT 'Patient',
  `created_at`    TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP
                                   ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email`    (`email`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- TABLE: patients
-- =============================================================================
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
  `updated_at`        TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
                                    ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_patients_user_id` (`user_id`),
  CONSTRAINT `fk_patients_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- TABLE: equipment
-- =============================================================================
CREATE TABLE `equipment` (
  `id`               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `name`             VARCHAR(150)  NOT NULL,
  `category`         VARCHAR(80)   DEFAULT NULL,
  `model`            VARCHAR(100)  DEFAULT NULL,
  `serial_number`    VARCHAR(100)  DEFAULT NULL,
  `location`         VARCHAR(100)  DEFAULT NULL,
  `status`           ENUM('Available','In Use','Maintenance','Retired')
                                   NOT NULL DEFAULT 'Available',
  `purchase_date`    DATE          DEFAULT NULL,
  `warranty_expiry`  DATE          DEFAULT NULL,
  `last_calibrated`  DATE          DEFAULT NULL,
  `next_calibration` DATE          DEFAULT NULL,
  `notes`            TEXT          DEFAULT NULL,
  `added_by`         INT UNSIGNED  DEFAULT NULL,
  `created_at`       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
                                   ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_equipment_added_by`
    FOREIGN KEY (`added_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- TABLE: experiments
-- =============================================================================
CREATE TABLE `experiments` (
  `id`            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `title`         VARCHAR(200)  NOT NULL,
  `description`   TEXT          DEFAULT NULL,
  `researcher_id` INT UNSIGNED  DEFAULT NULL,
  `start_date`    DATE          DEFAULT NULL,
  `end_date`      DATE          DEFAULT NULL,
  `status`        ENUM('Ongoing','Completed','Paused','Cancelled')
                                NOT NULL DEFAULT 'Ongoing',
  `results`       TEXT          DEFAULT NULL,
  `notes`         TEXT          DEFAULT NULL,
  `created_at`    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
                                ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_experiments_researcher`
    FOREIGN KEY (`researcher_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- TABLE: experiment_equipment  (junction / composite PK)
-- =============================================================================
CREATE TABLE `experiment_equipment` (
  `experiment_id` INT UNSIGNED NOT NULL,
  `equipment_id`  INT UNSIGNED NOT NULL,
  PRIMARY KEY (`experiment_id`, `equipment_id`),
  CONSTRAINT `fk_exp_equip_experiment`
    FOREIGN KEY (`experiment_id`) REFERENCES `experiments` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_exp_equip_equipment`
    FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- TABLE: lab_schedules
-- =============================================================================
CREATE TABLE `lab_schedules` (
  `id`             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `title`          VARCHAR(200)  NOT NULL,
  `equipment_id`   INT UNSIGNED  DEFAULT NULL,
  `scheduled_date` DATE          NOT NULL,
  `start_time`     TIME          NOT NULL,
  `end_time`       TIME          NOT NULL,
  `purpose`        TEXT          DEFAULT NULL,
  `booked_by`      INT UNSIGNED  DEFAULT NULL,
  `status`         ENUM('Scheduled','Done','Cancelled')
                                 NOT NULL DEFAULT 'Scheduled',
  `notes`          TEXT          DEFAULT NULL,
  `created_at`     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
                                 ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_schedules_equipment`
    FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_schedules_booked_by`
    FOREIGN KEY (`booked_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- TABLE: lab_tests
-- =============================================================================
CREATE TABLE `lab_tests` (
  `id`           INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `code`         VARCHAR(20)    NOT NULL,
  `name`         VARCHAR(150)   NOT NULL,
  `category`     VARCHAR(80)    DEFAULT NULL,
  `description`  TEXT           DEFAULT NULL,
  `normal_range` VARCHAR(100)   DEFAULT NULL,
  `unit`         VARCHAR(40)    DEFAULT NULL,
  `turnaround`   VARCHAR(40)    DEFAULT NULL,
  `price`        DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
  `is_active`    TINYINT(1)     NOT NULL DEFAULT 1,
  `created_at`   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_lab_tests_code` (`code`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- TABLE: test_requests
-- =============================================================================
CREATE TABLE `test_requests` (
  `id`           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `patient_id`   INT UNSIGNED  NOT NULL,
  `test_id`      INT UNSIGNED  NOT NULL,
  `requested_by` INT UNSIGNED  DEFAULT NULL,
  `request_date` DATE          NOT NULL,
  `sample_date`  DATE          DEFAULT NULL,
  `priority`     ENUM('Routine','Urgent','STAT')
                               NOT NULL DEFAULT 'Routine',
  `status`       ENUM('Pending','Sample Collected','Processing','Completed','Cancelled')
                               NOT NULL DEFAULT 'Pending',
  `notes`        TEXT          DEFAULT NULL,
  `created_at`   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
                               ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_test_requests_patient`
    FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_test_requests_test`
    FOREIGN KEY (`test_id`) REFERENCES `lab_tests` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_test_requests_requested_by`
    FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- TABLE: test_results
-- =============================================================================
CREATE TABLE `test_results` (
  `id`             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `request_id`     INT UNSIGNED  NOT NULL,
  `result_value`   VARCHAR(200)  DEFAULT NULL,
  `unit`           VARCHAR(40)   DEFAULT NULL,
  `normal_range`   VARCHAR(100)  DEFAULT NULL,
  `interpretation` ENUM('Normal','Abnormal Low','Abnormal High','Critical')
                                 NOT NULL DEFAULT 'Normal',
  `remarks`        TEXT          DEFAULT NULL,
  `performed_by`   INT UNSIGNED  DEFAULT NULL,
  `verified_by`    INT UNSIGNED  DEFAULT NULL,
  `result_date`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `is_released`    TINYINT(1)    NOT NULL DEFAULT 0,
  `released_at`    DATETIME      DEFAULT NULL,
  `created_at`     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
                                 ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_test_results_request` (`request_id`),
  CONSTRAINT `fk_test_results_request`
    FOREIGN KEY (`request_id`) REFERENCES `test_requests` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_test_results_performed_by`
    FOREIGN KEY (`performed_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_test_results_verified_by`
    FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- TABLE: appointments
-- =============================================================================
CREATE TABLE `appointments` (
  `id`               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `patient_id`       INT UNSIGNED  NOT NULL,
  `appointment_date` DATE          NOT NULL,
  `appointment_time` TIME          NOT NULL,
  `purpose`          VARCHAR(200)  DEFAULT NULL,
  `status`           ENUM('Scheduled','Confirmed','Completed','Cancelled','No Show')
                                   NOT NULL DEFAULT 'Scheduled',
  `notes`            TEXT          DEFAULT NULL,
  `created_by`       INT UNSIGNED  DEFAULT NULL,
  `created_at`       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
                                   ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_appointments_patient`
    FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_appointments_created_by`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- TABLE: audit_logs
-- =============================================================================
CREATE TABLE `audit_logs` (
  `id`          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED  DEFAULT NULL,
  `user_name`   VARCHAR(120)  DEFAULT NULL,
  `action`      VARCHAR(50)   DEFAULT NULL,
  `entity`      VARCHAR(80)   DEFAULT NULL,
  `entity_id`   INT UNSIGNED  DEFAULT NULL,
  `description` TEXT          DEFAULT NULL,
  `ip_address`  VARCHAR(45)   DEFAULT NULL,
  `created_at`  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_user_id`   (`user_id`),
  KEY `idx_audit_action`    (`action`),
  KEY `idx_audit_entity`    (`entity`),
  KEY `idx_audit_created_at`(`created_at`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- TABLE: password_reset_tokens
-- =============================================================================
CREATE TABLE `password_reset_tokens` (
  `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED  NOT NULL,
  `token`      VARCHAR(64)   NOT NULL,
  `expires_at` DATETIME      NOT NULL,
  `used`       TINYINT(1)    NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_prt_token` (`token`),
  CONSTRAINT `fk_prt_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =============================================================================
-- SEED DATA
-- =============================================================================

-- -----------------------------------------------------------------------------
-- Users
-- Passwords:
--   admin123  -> $2y$10$exM.kcGjnGeLWca4hicFcOPGChIYtG1vl9KemC9w1W41b4TBaHpvK
--   staff123  -> $2y$10$RRg2RvIXIQppscJ2FV0N/ekiVhtJJ7d/e5x5zkjdOEsnJI/egmG7K
--   patient123-> $2y$10$Tl3f..IBBRT5oCr87SRXKe0EQar9qb/VRpwFoub9jOqcBz5ZDLxY2
-- -----------------------------------------------------------------------------
INSERT INTO `users`
  (`full_name`, `username`, `password_hash`, `email`, `role`)
VALUES
  -- Admin
  (
    'System Administrator',
    'admin',
    '$2y$10$exM.kcGjnGeLWca4hicFcOPGChIYtG1vl9KemC9w1W41b4TBaHpvK',
    'admin@tibebegihon.et',
    'Admin'
  ),
  -- Doctors
  (
    'Dr. Kebede Alemu',
    'kebede.alemu',
    '$2y$10$RRg2RvIXIQppscJ2FV0N/ekiVhtJJ7d/e5x5zkjdOEsnJI/egmG7K',
    'kebede.alemu@tibebegihon.et',
    'Doctor'
  ),
  (
    'Dr. Mekdes Hailu',
    'mekdes.hailu',
    '$2y$10$RRg2RvIXIQppscJ2FV0N/ekiVhtJJ7d/e5x5zkjdOEsnJI/egmG7K',
    'mekdes.hailu@tibebegihon.et',
    'Doctor'
  ),
  -- Technicians
  (
    'Alem Tadesse',
    'alem.tadesse',
    '$2y$10$RRg2RvIXIQppscJ2FV0N/ekiVhtJJ7d/e5x5zkjdOEsnJI/egmG7K',
    'alem.tadesse@tibebegihon.et',
    'Technician'
  ),
  (
    'Meron Haile',
    'meron.haile',
    '$2y$10$RRg2RvIXIQppscJ2FV0N/ekiVhtJJ7d/e5x5zkjdOEsnJI/egmG7K',
    'meron.haile@tibebegihon.et',
    'Technician'
  ),
  (
    'Biruk Tesfaye',
    'biruk.tesfaye',
    '$2y$10$RRg2RvIXIQppscJ2FV0N/ekiVhtJJ7d/e5x5zkjdOEsnJI/egmG7K',
    'biruk.tesfaye@tibebegihon.et',
    'Technician'
  ),
  -- Researchers
  (
    'Dr. Yonas Bekele',
    'yonas.bekele',
    '$2y$10$RRg2RvIXIQppscJ2FV0N/ekiVhtJJ7d/e5x5zkjdOEsnJI/egmG7K',
    'yonas.bekele@tibebegihon.et',
    'Researcher'
  ),
  (
    'Dr. Tigist Alemu',
    'tigist.alemu',
    '$2y$10$RRg2RvIXIQppscJ2FV0N/ekiVhtJJ7d/e5x5zkjdOEsnJI/egmG7K',
    'tigist.alemu@tibebegihon.et',
    'Researcher'
  ),
  -- Patients
  (
    'Abebe Girma',
    'abebe.girma',
    '$2y$10$Tl3f..IBBRT5oCr87SRXKe0EQar9qb/VRpwFoub9jOqcBz5ZDLxY2',
    'abebe.girma@gmail.com',
    'Patient'
  ),
  (
    'Selamawit Kebede',
    'selam.kebede',
    '$2y$10$Tl3f..IBBRT5oCr87SRXKe0EQar9qb/VRpwFoub9jOqcBz5ZDLxY2',
    'selam.kebede@gmail.com',
    'Patient'
  ),
  (
    'Dawit Mulugeta',
    'dawit.mulugeta',
    '$2y$10$Tl3f..IBBRT5oCr87SRXKe0EQar9qb/VRpwFoub9jOqcBz5ZDLxY2',
    'dawit.mulugeta@gmail.com',
    'Patient'
  ),
  (
    'Hiwot Tesfaye',
    'hiwot.tesfaye',
    '$2y$10$Tl3f..IBBRT5oCr87SRXKe0EQar9qb/VRpwFoub9jOqcBz5ZDLxY2',
    'hiwot.tesfaye@gmail.com',
    'Patient'
  ),
  (
    'Getachew Worku',
    'getachew.worku',
    '$2y$10$Tl3f..IBBRT5oCr87SRXKe0EQar9qb/VRpwFoub9jOqcBz5ZDLxY2',
    'getachew.worku@gmail.com',
    'Patient'
  );

-- -----------------------------------------------------------------------------
-- Patient profiles  (SELECT subqueries resolve user_id by username)
-- -----------------------------------------------------------------------------
INSERT INTO `patients`
  (`user_id`, `date_of_birth`, `gender`, `phone`, `address`,
   `blood_group`, `emergency_contact`, `emergency_phone`, `medical_notes`)
VALUES
  (
    (SELECT `id` FROM `users` WHERE `username` = 'abebe.girma'),
    '1990-03-15', 'Male', '+251911234567', 'Bahir Dar, Amhara',
    'O+', 'Almaz Girma', '+251922345678', 'Hypertension on medication'
  ),
  (
    (SELECT `id` FROM `users` WHERE `username` = 'selam.kebede'),
    '1995-07-22', 'Female', '+251933456789', 'Bahir Dar, Amhara',
    'A+', 'Kebede Haile', '+251944567890', 'Diabetic Type 2'
  ),
  (
    (SELECT `id` FROM `users` WHERE `username` = 'dawit.mulugeta'),
    '1985-11-08', 'Male', '+251955678901', 'Gondar, Amhara',
    'B+', 'Tigist Mulugeta', '+251966789012', 'No known allergies'
  ),
  (
    (SELECT `id` FROM `users` WHERE `username` = 'hiwot.tesfaye'),
    '2000-01-30', 'Female', '+251977890123', 'Bahir Dar, Amhara',
    'AB+', 'Tesfaye Alemu', '+251988901234', 'Asthma, uses inhaler'
  ),
  (
    (SELECT `id` FROM `users` WHERE `username` = 'getachew.worku'),
    '1978-05-19', 'Male', '+251999012345', 'Debre Markos',
    'O-', 'Worku Tadesse', '+251910123456', 'Previous malaria history'
  );

-- -----------------------------------------------------------------------------
-- Equipment  (added_by = admin)
-- -----------------------------------------------------------------------------
INSERT INTO `equipment`
  (`name`, `category`, `model`, `serial_number`, `location`, `status`,
   `purchase_date`, `warranty_expiry`, `last_calibrated`, `next_calibration`,
   `added_by`)
VALUES
  (
    'Hematology Analyzer', 'Hematology', 'Sysmex XN-1000', 'SN-HEM-001',
    'Lab Room A', 'Available',
    '2022-01-15', '2025-01-15', '2024-01-15', '2025-01-15',
    (SELECT `id` FROM `users` WHERE `username` = 'admin')
  ),
  (
    'Blood Chemistry Analyzer', 'Chemistry', 'Roche Cobas c311', 'SN-CHEM-002',
    'Lab Room B', 'Available',
    '2021-06-10', '2024-06-10', '2024-06-10', '2025-06-10',
    (SELECT `id` FROM `users` WHERE `username` = 'admin')
  ),
  (
    'Urine Analyzer', 'Urinalysis', 'Sysmex UX-2000', 'SN-URIN-003',
    'Lab Room A', 'Available',
    '2023-03-20', '2026-03-20', '2024-03-20', '2025-03-20',
    (SELECT `id` FROM `users` WHERE `username` = 'admin')
  ),
  (
    'Microscope (Binocular)', 'Microbiology', 'Olympus CX23', 'SN-MICR-004',
    'Lab Room C', 'Available',
    '2020-09-05', '2023-09-05', '2024-09-05', '2025-09-05',
    (SELECT `id` FROM `users` WHERE `username` = 'admin')
  ),
  (
    'Centrifuge', 'General', 'Eppendorf 5810R', 'SN-CENT-005',
    'Lab Room B', 'Available',
    '2022-11-30', '2025-11-30', '2024-11-30', '2025-11-30',
    (SELECT `id` FROM `users` WHERE `username` = 'admin')
  );

-- -----------------------------------------------------------------------------
-- Lab tests catalog
-- -----------------------------------------------------------------------------
INSERT INTO `lab_tests`
  (`code`, `name`, `category`, `description`, `normal_range`, `unit`,
   `turnaround`, `price`, `is_active`)
VALUES
  ('CBC',   'Complete Blood Count',           'Hematology',
   'Measures red cells, white cells, platelets, hemoglobin',
   'RBC: 4.5-5.5 M/uL',          'M/uL',    '2 hours',  150.00, 1),

  ('FBS',   'Fasting Blood Sugar',            'Blood Chemistry',
   'Glucose level after 8-hour fast',
   '70-100 mg/dL',                'mg/dL',   '1 hour',   100.00, 1),

  ('HBA1C', 'Glycated Hemoglobin (HbA1c)',    'Blood Chemistry',
   '3-month average blood sugar control',
   '<5.7%',                       '%',       '2 hours',  250.00, 1),

  ('KFT',   'Kidney Function Test',           'Blood Chemistry',
   'Creatinine, BUN, uric acid, electrolytes',
   'Creatinine: 0.6-1.2 mg/dL',  'mg/dL',   '3 hours',  350.00, 1),

  ('LFT',   'Liver Function Test',            'Blood Chemistry',
   'ALT, AST, ALP, bilirubin, albumin',
   'ALT: 7-56 U/L',               'U/L',     '3 hours',  350.00, 1),

  ('LIPID', 'Lipid Profile',                  'Blood Chemistry',
   'Total cholesterol, LDL, HDL, triglycerides',
   'Total <200 mg/dL',            'mg/dL',   '2 hours',  300.00, 1),

  ('UA',    'Urinalysis Complete',            'Urinalysis',
   'Physical, chemical and microscopic urine exam',
   'See report',                  '',        '1 hour',    80.00, 1),

  ('MP',    'Malaria Parasite Test',          'Microbiology',
   'Detects malaria parasites in blood smear',
   'Negative',                    '',        '1 hour',   100.00, 1),

  ('HIV',   'HIV 1 and 2 Antibody Test',      'Serology',
   'Detects HIV antibodies',
   'Non-reactive',                '',        '1 hour',   150.00, 1),

  ('WIDAL', 'Widal Test (Typhoid)',            'Serology',
   'Detects Salmonella typhi antibodies',
   'Titer <1:80',                 '',        '2 hours',  120.00, 1),

  ('BHCG',  'Beta-HCG Pregnancy Test',        'Hormones',
   'Detects pregnancy hormone',
   'Non-pregnant <5 mIU/mL',     'mIU/mL',  '1 hour',   120.00, 1),

  ('TROP',  'Troponin I (Cardiac)',            'Cardiac',
   'Heart muscle damage marker',
   '<0.04 ng/mL',                 'ng/mL',   '1 hour',   400.00, 1);

-- -----------------------------------------------------------------------------
-- Test requests  (patient_id and test_id resolved via SELECT subqueries)
-- -----------------------------------------------------------------------------
INSERT INTO `test_requests`
  (`patient_id`, `test_id`, `requested_by`, `request_date`, `priority`,
   `status`, `notes`)
VALUES
  (
    -- abebe.girma -> CBC
    (SELECT `id` FROM `patients`
     WHERE `user_id` = (SELECT `id` FROM `users` WHERE `username` = 'abebe.girma')),
    (SELECT `id` FROM `lab_tests` WHERE `code` = 'CBC'),
    (SELECT `id` FROM `users` WHERE `username` = 'kebede.alemu'),
    '2026-05-01', 'Routine', 'Completed', 'Routine checkup'
  ),
  (
    -- selam.kebede -> FBS
    (SELECT `id` FROM `patients`
     WHERE `user_id` = (SELECT `id` FROM `users` WHERE `username` = 'selam.kebede')),
    (SELECT `id` FROM `lab_tests` WHERE `code` = 'FBS'),
    (SELECT `id` FROM `users` WHERE `username` = 'kebede.alemu'),
    '2026-05-02', 'Urgent', 'Completed', 'Diabetes monitoring'
  ),
  (
    -- hiwot.tesfaye -> CBC
    (SELECT `id` FROM `patients`
     WHERE `user_id` = (SELECT `id` FROM `users` WHERE `username` = 'hiwot.tesfaye')),
    (SELECT `id` FROM `lab_tests` WHERE `code` = 'CBC'),
    (SELECT `id` FROM `users` WHERE `username` = 'mekdes.hailu'),
    '2026-05-05', 'Routine', 'Pending', 'Annual checkup'
  );

-- -----------------------------------------------------------------------------
-- Test results  (request_id resolved via correlated SELECT subqueries)
-- -----------------------------------------------------------------------------

-- Result 1: abebe.girma CBC (Completed, released)
INSERT INTO `test_results`
  (`request_id`, `result_value`, `unit`, `normal_range`, `interpretation`,
   `remarks`, `performed_by`, `is_released`, `released_at`)
VALUES
  (
    (SELECT tr.`id` FROM `test_requests` tr
       JOIN `patients`  p  ON p.`id`  = tr.`patient_id`
       JOIN `users`     u  ON u.`id`  = p.`user_id`
       JOIN `lab_tests` lt ON lt.`id` = tr.`test_id`
     WHERE u.`username` = 'abebe.girma'
       AND lt.`code`    = 'CBC'
     LIMIT 1),
    '4.8', 'M/uL', '4.5-5.5 M/uL', 'Normal',
    'Within normal limits',
    (SELECT `id` FROM `users` WHERE `username` = 'alem.tadesse'),
    1, '2026-05-01 14:30:00'
  );

-- Result 2: selam.kebede FBS (Completed, released)
INSERT INTO `test_results`
  (`request_id`, `result_value`, `unit`, `normal_range`, `interpretation`,
   `remarks`, `performed_by`, `is_released`, `released_at`)
VALUES
  (
    (SELECT tr.`id` FROM `test_requests` tr
       JOIN `patients`  p  ON p.`id`  = tr.`patient_id`
       JOIN `users`     u  ON u.`id`  = p.`user_id`
       JOIN `lab_tests` lt ON lt.`id` = tr.`test_id`
     WHERE u.`username` = 'selam.kebede'
       AND lt.`code`    = 'FBS'
     LIMIT 1),
    '145', 'mg/dL', '70-100 mg/dL', 'Abnormal High',
    'Elevated - patient is diabetic',
    (SELECT `id` FROM `users` WHERE `username` = 'meron.haile'),
    1, '2026-05-02 11:00:00'
  );

-- -----------------------------------------------------------------------------
-- Appointments
-- -----------------------------------------------------------------------------
INSERT INTO `appointments`
  (`patient_id`, `appointment_date`, `appointment_time`, `purpose`,
   `status`, `created_by`)
VALUES
  (
    (SELECT `id` FROM `patients`
     WHERE `user_id` = (SELECT `id` FROM `users` WHERE `username` = 'abebe.girma')),
    '2026-05-10', '09:00:00', 'Sample Collection', 'Confirmed',
    (SELECT `id` FROM `users` WHERE `username` = 'kebede.alemu')
  ),
  (
    (SELECT `id` FROM `patients`
     WHERE `user_id` = (SELECT `id` FROM `users` WHERE `username` = 'selam.kebede')),
    '2026-05-12', '10:30:00', 'Follow-up Consultation', 'Scheduled',
    (SELECT `id` FROM `users` WHERE `username` = 'mekdes.hailu')
  ),
  (
    (SELECT `id` FROM `patients`
     WHERE `user_id` = (SELECT `id` FROM `users` WHERE `username` = 'dawit.mulugeta')),
    '2026-05-08', '08:30:00', 'Result Collection', 'Completed',
    (SELECT `id` FROM `users` WHERE `username` = 'alem.tadesse')
  );

-- -----------------------------------------------------------------------------
-- Lab schedules
-- -----------------------------------------------------------------------------
INSERT INTO `lab_schedules`
  (`title`, `equipment_id`, `scheduled_date`, `start_time`, `end_time`,
   `purpose`, `booked_by`, `status`)
VALUES
  (
    'CBC Analysis Run',
    (SELECT `id` FROM `equipment` WHERE `serial_number` = 'SN-HEM-001'),
    '2026-05-10', '08:00:00', '10:00:00',
    'Daily CBC batch processing',
    (SELECT `id` FROM `users` WHERE `username` = 'alem.tadesse'),
    'Scheduled'
  ),
  (
    'Chemistry Panel',
    (SELECT `id` FROM `equipment` WHERE `serial_number` = 'SN-CHEM-002'),
    '2026-05-10', '10:00:00', '12:00:00',
    'FBS and LFT batch',
    (SELECT `id` FROM `users` WHERE `username` = 'meron.haile'),
    'Scheduled'
  );

-- -----------------------------------------------------------------------------
-- Experiments
-- -----------------------------------------------------------------------------
INSERT INTO `experiments`
  (`title`, `description`, `researcher_id`, `start_date`, `status`)
VALUES
  (
    'Blood Glucose Monitoring Study',
    'Longitudinal study on blood glucose patterns in diabetic patients',
    (SELECT `id` FROM `users` WHERE `username` = 'yonas.bekele'),
    '2026-04-01',
    'Ongoing'
  );

-- =============================================================================
-- CREDENTIALS SUMMARY
-- =============================================================================
--
--  Role          Username           Password     Email
--  ------------- ------------------ ------------ ----------------------------
--  Admin         admin              admin123     admin@tibebegihon.et
--  Doctor        kebede.alemu       staff123     kebede.alemu@tibebegihon.et
--  Doctor        mekdes.hailu       staff123     mekdes.hailu@tibebegihon.et
--  Technician    alem.tadesse       staff123     alem.tadesse@tibebegihon.et
--  Technician    meron.haile        staff123     meron.haile@tibebegihon.et
--  Technician    biruk.tesfaye      staff123     biruk.tesfaye@tibebegihon.et
--  Researcher    yonas.bekele       staff123     yonas.bekele@tibebegihon.et
--  Researcher    tigist.alemu       staff123     tigist.alemu@tibebegihon.et
--  Patient       abebe.girma        patient123   abebe.girma@gmail.com
--  Patient       selam.kebede       patient123   selam.kebede@gmail.com
--  Patient       dawit.mulugeta     patient123   dawit.mulugeta@gmail.com
--  Patient       hiwot.tesfaye      patient123   hiwot.tesfaye@gmail.com
--  Patient       getachew.worku     patient123   getachew.worku@gmail.com
--
-- =============================================================================
-- END OF FILE: medlab_fixed.sql
-- MedLab - Tibebe Ghion Specialized Hospital
-- =============================================================================
