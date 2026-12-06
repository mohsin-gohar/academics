-- Academics - Migration 0016: Complete Fee Management System
-- Applied: After 0015_transport_tables.sql

-- ============================================================
-- FEE STRUCTURES — Configurable fee heads for each class/session
-- ============================================================
DROP TABLE IF EXISTS `fee_structures`;
CREATE TABLE `fee_structures` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `school_id` int(11) NOT NULL,
  `class_grade` varchar(20) DEFAULT NULL,  -- e.g., 'Grade 1', 'Grade 2', 'O-Level', 'A-Level', NULL for all
  `program` varchar(50) DEFAULT NULL,      -- e.g., 'Main', 'Science', 'Humanities', NULL for all
  `academic_year` varchar(9) NOT NULL,     -- e.g., '2024-25'
  `session` varchar(20) DEFAULT NULL,      -- e.g., '2024', NULL for all sessions
  `fee_head` varchar(50) NOT NULL,         -- e.g., 'Tuition', 'Admission', 'Examination'
  `fee_type` enum('one_time','monthly','annual','per_installment') NOT NULL DEFAULT 'monthly',
  `total_fee` decimal(10,2) DEFAULT NULL,  -- Total course/year fee
  `monthly_fee` decimal(10,2) DEFAULT NULL, -- Monthly fee amount
  `installment_amount` decimal(10,2) DEFAULT NULL,
  `number_of_installments` int(11) DEFAULT NULL,
  `due_date_day` int(11) DEFAULT NULL,     -- Day of month due (e.g., 1 or 5 or 20)
  `due_date_month` int(11) DEFAULT NULL,   -- Month number or 0 for all
  `late_fee_type` enum('none','fixed','per_day') DEFAULT 'none',
  `late_fee_amount` decimal(10,2) DEFAULT 0.00,
  `late_fee_grace_days` int(11) DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  UNIQUE KEY `uq_structure_school_class_year_head` (`school_id`,`class_grade`,`program`,`academic_year`,`session`,`fee_head`),
  KEY `idx_structure_school` (`school_id`),
  KEY `idx_structure_year` (`academic_year`),
  KEY `idx_structure_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- FEE INSTALLMENTS — Generated installments per student
-- ============================================================
DROP TABLE IF EXISTS `fee_installments`;
CREATE TABLE `fee_installments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `school_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `fee_structure_id` int(11) NOT NULL,
  `academic_year` varchar(9) NOT NULL,
  `session` varchar(20) NOT NULL,
  `installment_number` int(11) NOT NULL,
  `due_date` date NOT NULL,
  `original_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `concession_amount` decimal(10,2) DEFAULT 0.00,
  `adjusted_amount` decimal(10,2) DEFAULT 0.00,    -- Amount after concessions/adjustments
  `amount_paid` decimal(10,2) DEFAULT 0.00,
  `status` enum('Upcoming','Unpaid','Partially Paid','Paid','Overdue','Waived','Cancelled') NOT NULL DEFAULT 'Upcoming',
  `is_late_fee` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  UNIQUE KEY `uq_installment_student_school_session` (`school_id`,`student_id`,`installment_number`,`academic_year`,`session`),
  KEY `idx_installment_student` (`student_id`,`school_id`),
  KEY `idx_installment_due` (`due_date`),
  KEY `idx_installment_status` (`status`),
  KEY `idx_installment_structure` (`fee_structure_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- PAYMENTS — Manually recorded offline payments only
-- ============================================================
DROP TABLE IF EXISTS `payments`;
CREATE TABLE `payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `school_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `installment_id` int(11) DEFAULT NULL,  -- NULL if lump-sum not tied to specific installment
  `fee_head` varchar(50) DEFAULT NULL,    -- The fee head this payment covers
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_date` datetime NOT NULL DEFAULT current_timestamp(),
  `payment_method` enum('cash','cheque','bank_transfer','other') NOT NULL DEFAULT 'cash',
  `receipt_number` varchar(50) NOT NULL UNIQUE,
  `collected_by` int(11) DEFAULT NULL,  -- user_id who recorded the payment
  `remarks` text,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  KEY `idx_payment_student` (`student_id`,`school_id`),
  KEY `idx_payment_receipt` (`receipt_number`),
  KEY `idx_payment_date` (`payment_date`),
  KEY `idx_payment_installment` (`installment_id`,`school_id`),
  CONSTRAINT `fk_payment_student` FOREIGN KEY (`student_id`,`school_id`) REFERENCES `students` (`id`,`school_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_payment_installment` FOREIGN KEY (`installment_id`,`school_id`) REFERENCES `fee_installments` (`id`,`school_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_payment_collected_by` FOREIGN KEY (`collected_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- FEE CONCESSIONS AND SCHOLARSHIPS
-- ============================================================
DROP TABLE IF EXISTS `fee_concessions`;
CREATE TABLE `fee_concessions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `school_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `academic_year` varchar(9) NOT NULL,
  `concession_type` enum('sibling','merit','need_based','staff_child','special','fixed_amount','percentage') NOT NULL,
  `concession_percentage` decimal(5,2) DEFAULT NULL,   -- e.g., 10.00 for 10%
  `concession_amount` decimal(10,2) DEFAULT NULL,     -- Fixed amount if type is 'fixed_amount'
  `reason` text,
  `authorized_by` int(11) DEFAULT NULL,   -- user_id who approved
  `authorized_at` datetime DEFAULT NULL,
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,       -- NULL = until cancelled
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  KEY `idx_concession_student` (`student_id`,`school_id`),
  KEY `idx_concession_active` (`is_active`),
  KEY `idx_concession_authorized` (`authorized_by`),
  CONSTRAINT `fk_concession_student` FOREIGN KEY (`student_id`,`school_id`) REFERENCES `students` (`id`,`school_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_concession_authorized` FOREIGN KEY (`authorized_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- LATE FEE APPLICATIONS — Track late fee applications per installment
-- ============================================================
DROP TABLE IF EXISTS `late_fee_applications`;
CREATE TABLE `late_fee_applications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `school_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `installment_id` int(11) DEFAULT NULL,
  `academic_year` varchar(9) NOT NULL,
  `applied_at` datetime NOT NULL DEFAULT current_timestamp(),
  `late_fee_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `late_fee_type` enum('fixed','per_day') DEFAULT 'fixed',
  `days_overdue` int(11) DEFAULT 0,
  `is_applied` tinyint(1) DEFAULT 1,
  `removed_at` datetime DEFAULT NULL,
  `reason` text,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  KEY `idx_late_student` (`student_id`,`school_id`),
  KEY `idx_late_installment` (`installment_id`,`school_id`),
  KEY `idx_late_applied_at` (`applied_at`),
  CONSTRAINT `fk_late_student` FOREIGN KEY (`student_id`,`school_id`) REFERENCES `students` (`id`,`school_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_late_installment` FOREIGN KEY (`installment_id`,`school_id`) REFERENCES `fee_installments` (`id`,`school_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================--
-- FEE LEDGER — Chronological entry for every student's fee history
-- ============================================================
DROP TABLE IF EXISTS `fee_ledger`;
CREATE TABLE `fee_ledger` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `school_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `entry_date` date NOT NULL,
  `description` varchar(200) NOT NULL,
  `charge_amount` decimal(10,2) DEFAULT 0.00,  -- Positive for charges
  `payment_amount` decimal(10,2) DEFAULT 0.00,  -- Positive for payments
  `balance_before` decimal(10,2) NOT NULL DEFAULT 0.00,
  `balance_after` decimal(10,2) NOT NULL DEFAULT 0.00,
  `fee_head` varchar(50) DEFAULT NULL,
  `installment_number` int(11) DEFAULT NULL,
  `academic_year` varchar(9) DEFAULT NULL,
  `session` varchar(20) DEFAULT NULL,
  `payment_method` enum('cash','cheque','bank_transfer','other') DEFAULT NULL,
  `receipt_number` varchar(50) DEFAULT NULL,
  `collected_by` int(11) DEFAULT NULL,
  `concession_applied` decimal(10,2) DEFAULT 0.00,
  `is_reversal` tinyint(1) DEFAULT 0,
  `reversed_entry_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  KEY `idx_ledger_student` (`student_id`,`school_id`),
  KEY `idx_ledger_date` (`entry_date`),
  KEY `idx_ledger_school` (`school_id`),
  CONSTRAINT `fk_ledger_student` FOREIGN KEY (`student_id`,`school_id`) REFERENCES `students` (`id`,`school_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ledger_reversed` FOREIGN KEY (`reversed_entry_id`) REFERENCES `fee_ledger` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================--
-- REFUNDS AND ADJUSTMENTS — Reversal records with audit
-- ============================================================
DROP TABLE IF EXISTS `fee_adjustments`;
CREATE TABLE `fee_adjustments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `school_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `adjustment_type` enum('concession','refund','reversal','waiver','cancellation') NOT NULL,
  `related_ledger_entry_id` int(11) DEFAULT NULL,
  `related_payment_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `reason` text NOT NULL,
  `authorized_by` int(11) DEFAULT NULL,
  `authorized_at` datetime NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  KEY `idx_adjustment_student` (`student_id`,`school_id`),
  KEY `idx_adjustment_authorized` (`authorized_by`),
  CONSTRAINT `fk_adjustment_student` FOREIGN KEY (`student_id`,`school_id`) REFERENCES `students` (`id`,`school_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_adjustment_authorized` FOREIGN KEY (`authorized_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_adjustment_ledger` FOREIGN KEY (`related_ledger_entry_id`) REFERENCES `fee_ledger` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_adjustment_payment` FOREIGN KEY (`related_payment_id`) REFERENCES `payments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DATABASE INDEXES AND REFERENCES
-- ============================================================

-- Ensure students table has school_id index (verify existing)
ALTER TABLE `students` ADD INDEX `idx_students_school` (`school_id`);

-- Update existing tables if needed
SET FOREIGN_KEY_CHECKS = 1;