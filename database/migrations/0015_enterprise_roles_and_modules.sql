-- 0015: Enterprise roles (Principal, Accountant, HR Manager, Librarian, Transport Manager)
-- plus the HR, Library and Transport module schemas.
-- Forward-only and safe to re-run: enum modification is idempotent and tables use IF NOT EXISTS.

-- ---------------------------------------------------------------------------
-- 1. Roles
-- ---------------------------------------------------------------------------
ALTER TABLE `users`
    MODIFY COLUMN `role` ENUM(
        'super_admin','school_admin','admin',
        'principal','accountant','hr_manager','librarian','transport_manager',
        'teacher','student','parent'
    ) NULL DEFAULT 'student';

-- ---------------------------------------------------------------------------
-- 2. HR module
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `departments` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id` INT NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `code` VARCHAR(20) DEFAULT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_departments_school_name` (`school_id`, `name`),
    CONSTRAINT `fk_departments_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `designations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id` INT NOT NULL,
    `department_id` INT UNSIGNED DEFAULT NULL,
    `title` VARCHAR(100) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_designations_school_title` (`school_id`, `title`),
    KEY `idx_designations_department` (`department_id`),
    CONSTRAINT `fk_designations_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_designations_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `employee_profiles` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `department_id` INT UNSIGNED DEFAULT NULL,
    `designation_id` INT UNSIGNED DEFAULT NULL,
    `employee_number` VARCHAR(50) NOT NULL,
    `employment_type` ENUM('full_time','part_time','contract','intern') NOT NULL DEFAULT 'full_time',
    `date_joined` DATE DEFAULT NULL,
    `contract_end` DATE DEFAULT NULL,
    `status` ENUM('active','on_leave','resigned','terminated') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_employee_profiles_number` (`school_id`, `employee_number`),
    UNIQUE KEY `uq_employee_profiles_user` (`user_id`),
    KEY `idx_employee_profiles_school` (`school_id`),
    KEY `idx_employee_profiles_department` (`department_id`),
    CONSTRAINT `fk_employee_profiles_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_employee_profiles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_employee_profiles_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_employee_profiles_designation` FOREIGN KEY (`designation_id`) REFERENCES `designations` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `salary_structures` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `basic_salary` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `housing_allowance` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `transport_allowance` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `other_allowance` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `tax_rate` DECIMAL(5,2) NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_salary_structures_user` (`school_id`, `user_id`),
    CONSTRAINT `fk_salary_structures_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_salary_structures_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payroll_periods` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id` INT NOT NULL,
    `period_label` VARCHAR(60) NOT NULL,
    `start_date` DATE NOT NULL,
    `end_date` DATE NOT NULL,
    `status` ENUM('open','processed','paid') NOT NULL DEFAULT 'open',
    `created_by` INT DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_payroll_periods_range` (`school_id`, `start_date`, `end_date`),
    CONSTRAINT `fk_payroll_periods_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payroll_items` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id` INT NOT NULL,
    `period_id` INT UNSIGNED NOT NULL,
    `user_id` INT NOT NULL,
    `gross_salary` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `deductions` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `tax_amount` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `net_salary` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `status` ENUM('draft','approved','paid') NOT NULL DEFAULT 'draft',
    `paid_at` DATETIME DEFAULT NULL,
    `payment_reference` VARCHAR(100) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_payroll_items_period_user` (`period_id`, `user_id`),
    KEY `idx_payroll_items_school` (`school_id`),
    CONSTRAINT `fk_payroll_items_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_payroll_items_period` FOREIGN KEY (`period_id`) REFERENCES `payroll_periods` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_payroll_items_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 3. Library module
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `library_categories` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id` INT NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_library_categories_school_name` (`school_id`, `name`),
    CONSTRAINT `fk_library_categories_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `library_authors` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id` INT NOT NULL,
    `name` VARCHAR(120) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_library_authors_school_name` (`school_id`, `name`),
    CONSTRAINT `fk_library_authors_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `library_books` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id` INT NOT NULL,
    `category_id` INT UNSIGNED DEFAULT NULL,
    `author_id` INT UNSIGNED DEFAULT NULL,
    `title` VARCHAR(200) NOT NULL,
    `isbn` VARCHAR(20) DEFAULT NULL,
    `publisher` VARCHAR(120) DEFAULT NULL,
    `published_year` SMALLINT DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_library_books_school` (`school_id`),
    KEY `idx_library_books_isbn` (`isbn`),
    CONSTRAINT `fk_library_books_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_library_books_category` FOREIGN KEY (`category_id`) REFERENCES `library_categories` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_library_books_author` FOREIGN KEY (`author_id`) REFERENCES `library_authors` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `library_copies` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id` INT NOT NULL,
    `book_id` INT UNSIGNED NOT NULL,
    `copy_code` VARCHAR(50) NOT NULL,
    `status` ENUM('available','issued','lost','damaged') NOT NULL DEFAULT 'available',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_library_copies_code` (`school_id`, `copy_code`),
    KEY `idx_library_copies_book` (`book_id`),
    CONSTRAINT `fk_library_copies_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_library_copies_book` FOREIGN KEY (`book_id`) REFERENCES `library_books` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `library_issues` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id` INT NOT NULL,
    `copy_id` INT UNSIGNED NOT NULL,
    `member_user_id` INT NOT NULL,
    `issued_by` INT DEFAULT NULL,
    `issued_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `due_date` DATE NOT NULL,
    `returned_at` DATETIME DEFAULT NULL,
    `status` ENUM('active','returned','lost') NOT NULL DEFAULT 'active',
    `fine_amount` DECIMAL(10,2) NOT NULL DEFAULT 0,
    `fine_paid` TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_library_issues_school` (`school_id`),
    KEY `idx_library_issues_member` (`member_user_id`),
    KEY `idx_library_issues_copy_status` (`copy_id`, `status`),
    CONSTRAINT `fk_library_issues_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_library_issues_copy` FOREIGN KEY (`copy_id`) REFERENCES `library_copies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_library_issues_member` FOREIGN KEY (`member_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 4. Transport module
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `transport_drivers` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id` INT NOT NULL,
    `user_id` INT DEFAULT NULL,
    `full_name` VARCHAR(120) NOT NULL,
    `phone` VARCHAR(30) DEFAULT NULL,
    `license_no` VARCHAR(50) DEFAULT NULL,
    `license_expiry` DATE DEFAULT NULL,
    `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_transport_drivers_license` (`school_id`, `license_no`),
    CONSTRAINT `fk_transport_drivers_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `transport_vehicles` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id` INT NOT NULL,
    `registration_no` VARCHAR(30) NOT NULL,
    `model` VARCHAR(100) DEFAULT NULL,
    `capacity` INT NOT NULL DEFAULT 0,
    `driver_id` INT UNSIGNED DEFAULT NULL,
    `status` ENUM('active','maintenance','inactive') NOT NULL DEFAULT 'active',
    `insurance_expiry` DATE DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_transport_vehicles_reg` (`school_id`, `registration_no`),
    CONSTRAINT `fk_transport_vehicles_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_transport_vehicles_driver` FOREIGN KEY (`driver_id`) REFERENCES `transport_drivers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `transport_routes` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id` INT NOT NULL,
    `route_name` VARCHAR(100) NOT NULL,
    `start_point` VARCHAR(120) DEFAULT NULL,
    `end_point` VARCHAR(120) DEFAULT NULL,
    `vehicle_id` INT UNSIGNED DEFAULT NULL,
    `driver_id` INT UNSIGNED DEFAULT NULL,
    `fee_amount` DECIMAL(10,2) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_transport_routes_name` (`school_id`, `route_name`),
    CONSTRAINT `fk_transport_routes_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_transport_routes_vehicle` FOREIGN KEY (`vehicle_id`) REFERENCES `transport_vehicles` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_transport_routes_driver` FOREIGN KEY (`driver_id`) REFERENCES `transport_drivers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `transport_stops` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id` INT NOT NULL,
    `route_id` INT UNSIGNED NOT NULL,
    `stop_name` VARCHAR(120) NOT NULL,
    `pickup_time` TIME DEFAULT NULL,
    `sequence_no` INT NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`),
    KEY `idx_transport_stops_route` (`route_id`),
    CONSTRAINT `fk_transport_stops_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_transport_stops_route` FOREIGN KEY (`route_id`) REFERENCES `transport_routes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `transport_allocations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id` INT NOT NULL,
    `student_id` INT NOT NULL,
    `route_id` INT UNSIGNED NOT NULL,
    `stop_id` INT UNSIGNED DEFAULT NULL,
    `academic_session` VARCHAR(20) NOT NULL DEFAULT '',
    `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_transport_allocations_student_session` (`student_id`, `academic_session`),
    KEY `idx_transport_allocations_route` (`route_id`),
    CONSTRAINT `fk_transport_allocations_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_transport_allocations_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_transport_allocations_route` FOREIGN KEY (`route_id`) REFERENCES `transport_routes` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_transport_allocations_stop` FOREIGN KEY (`stop_id`) REFERENCES `transport_stops` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `transport_fuel_records` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id` INT NOT NULL,
    `vehicle_id` INT UNSIGNED NOT NULL,
    `fuel_date` DATE NOT NULL,
    `liters` DECIMAL(10,2) NOT NULL DEFAULT 0,
    `cost` DECIMAL(10,2) NOT NULL DEFAULT 0,
    `odometer` INT DEFAULT NULL,
    `created_by` INT DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_transport_fuel_vehicle` (`vehicle_id`),
    CONSTRAINT `fk_transport_fuel_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_transport_fuel_vehicle` FOREIGN KEY (`vehicle_id`) REFERENCES `transport_vehicles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `transport_maintenance` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `school_id` INT NOT NULL,
    `vehicle_id` INT UNSIGNED NOT NULL,
    `maintenance_date` DATE NOT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `cost` DECIMAL(10,2) NOT NULL DEFAULT 0,
    `status` ENUM('scheduled','completed') NOT NULL DEFAULT 'completed',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_transport_maintenance_vehicle` (`vehicle_id`),
    CONSTRAINT `fk_transport_maintenance_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_transport_maintenance_vehicle` FOREIGN KEY (`vehicle_id`) REFERENCES `transport_vehicles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
