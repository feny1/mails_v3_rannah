-- SQL script for Project Implementation Documents

-- Create project_implementations table
CREATE TABLE IF NOT EXISTS `project_implementations` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `project_name` varchar(255) NOT NULL COMMENT 'اسم المشروع',
    `objective` text NOT NULL COMMENT 'الهدف من المشروع',
    `supervisor` varchar(255) NOT NULL COMMENT 'المسؤول/المشرف',
    `tools_used` text DEFAULT NULL COMMENT 'الأدوات المستخدمة',
    `implementation_period` varchar(255) DEFAULT NULL COMMENT 'فترة التنفيذ الزمنية',
    `project_requirements` text DEFAULT NULL COMMENT 'احتياجات تنفيذ المشروع',
    `results` text DEFAULT NULL COMMENT 'النتائج',
    `status` enum('DRAFT','PENDING','APPROVED','REJECTED','COMPLETED') DEFAULT 'DRAFT',
    `user_id` int(11) NOT NULL,
    `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `user_id` (`user_id`),
    KEY `created_at` (`created_at`),
    KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create project_implementation_attachments table
CREATE TABLE IF NOT EXISTS `project_implementation_attachments` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `project_id` int(11) NOT NULL,
    `file_name` varchar(255) NOT NULL,
    `file_path` varchar(500) NOT NULL,
    `file_size` int(11) DEFAULT NULL,
    `file_type` varchar(100) DEFAULT NULL,
    `uploaded_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `project_id` (`project_id`),
    CONSTRAINT `fk_project_attachments` FOREIGN KEY (`project_id`) REFERENCES `project_implementations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;