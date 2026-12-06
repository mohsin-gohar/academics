-- Academics - Migration 0015: Transport Management
-- Applied: After 0014_rate_limits.sql

-- DRIVERS TABLE
CREATE TABLE IF NOT EXISTS `drivers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `school_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `phone` VARCHAR(20) NULL,
    `license_number` VARCHAR(50) NULL,
    `status` ENUM('Active','Inactive','Suspended') DEFAULT 'Active',
    `hire_date` DATE NULL,
    `emergency_contact_name` VARCHAR(100) NULL,
    `emergency_contact_phone` VARCHAR(20) NULL,
    `created_by` INT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_drivers_school_email` (`school_id`, `email`),
    INDEX `idx_drivers_school` (`school_id`),
    INDEX `idx_drivers_user` (`user_id`),
    INDEX `idx_drivers_status` (`status`),
    FOREIGN KEY (`school_id`) REFERENCES `schools`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- VEHICLES TABLE
CREATE TABLE IF NOT EXISTS `vehicles` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `school_id` INT NOT NULL,
    `driver_id` INT NULL,
    `vehicle_number` VARCHAR(20) NOT NULL,
    `model` VARCHAR(100) NULL,
    `capacity` INT UNSIGNED DEFAULT 0,
    `license_plate` VARCHAR(20) NULL,
    `color` VARCHAR(20) NULL,
    `status` ENUM('Active','Inactive','Maintenance') DEFAULT 'Active',
    `insurance_expiry` DATE NULL,
    `registration_expiry` DATE NULL,
    `purchase_date` DATE NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_vehicles_school_number` (`school_id`, `vehicle_number`),
    INDEX `idx_vehicles_school` (`school_id`),
    INDEX `idx_vehicles_driver` (`driver_id`),
    INDEX `idx_vehicles_status` (`status`),
    FOREIGN KEY (`school_id`) REFERENCES `schools`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`driver_id`) REFERENCES `drivers`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ROUTES TABLE
CREATE TABLE IF NOT EXISTS `routes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `school_id` INT NOT NULL,
    `route_name` VARCHAR(100) NOT NULL,
    `description` TEXT NULL,
    `start_location` VARCHAR(200) NULL,
    `end_location` VARCHAR(200) NULL,
    `distance_km` DECIMAL(10,2) DEFAULT 0,
    `estimated_time_minutes` INT DEFAULT 0,
    `status` ENUM('Active','Inactive') DEFAULT 'Active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_routes_school_name` (`school_id`, `route_name`),
    INDEX `idx_routes_school` (`school_id`),
    INDEX `idx_routes_status` (`status`),
    FOREIGN KEY (`school_id`) REFERENCES `schools`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- STUDENT TRANSPORT ASSIGNMENTS TABLE
CREATE TABLE IF NOT EXISTS `student_transport` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `school_id` INT NOT NULL,
    `student_id` INT NOT NULL,
    `route_id` INT NULL,
    `vehicle_id` INT NULL,
    `driver_id` INT NULL,
    `assigned_date` DATE NOT NULL,
    `status` ENUM('Active','Inactive','Completed') DEFAULT 'Active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_student_transport` (`school_id`, `student_id`),
    INDEX `idx_student_transport_student` (`student_id`),
    INDEX `idx_student_transport_route` (`route_id`),
    INDEX `idx_student_transport_vehicle` (`vehicle_id`),
    INDEX `idx_student_transport_driver` (`driver_id`),
    INDEX `idx_student_transport_status` (`status`),
    FOREIGN KEY (`school_id`) REFERENCES `schools`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`route_id`) REFERENCES `routes`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`driver_id`) REFERENCES `drivers`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- TRANSPORT FEES TABLE
CREATE TABLE IF NOT EXISTS `transport_fees` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `school_id` INT NOT NULL,
    `student_id` INT NOT NULL,
    `route_id` INT NULL,
    `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `frequency` ENUM('monthly','termly','yearly') DEFAULT 'monthly',
    `status` ENUM('unpaid','paid','overdue') DEFAULT 'unpaid',
    `due_date` DATE NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_transportfee_school` (`school_id`),
    INDEX `idx_transportfee_student` (`student_id`),
    INDEX `idx_transportfee_route` (`route_id`),
    INDEX `idx_transportfee_status` (`status`),
    FOREIGN KEY (`school_id`) REFERENCES `schools`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`route_id`) REFERENCES `routes`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- VEHICLE MAINTENANCE TABLE
CREATE TABLE IF NOT EXISTS `vehicle_maintenance` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `vehicle_id` INT NOT NULL,
    `maintenance_date` DATE NOT NULL,
    `description` TEXT NULL,
    `cost` DECIMAL(10,2) DEFAULT 0.00,
    `performed_by` INT NULL,
    `status` ENUM('Scheduled','Completed') DEFAULT 'Scheduled',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_maint_vehicle` (`vehicle_id`),
    INDEX `idx_maint_date` (`maintenance_date`),
    FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`performed_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;