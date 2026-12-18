-- =============================================================================
-- TICH ERP - production schema PATCHES (intentional alters / drops)
-- =============================================================================
-- Run AFTER deploy/production.sql on production when localhost migrations included
-- DROP TABLE or MODIFY COLUMN changes that production.sql cannot apply.
--
-- production.sql is non-destructive (add-only). This file applies the deltas.
-- Safe to re-run: uses IF EXISTS / checks where possible.
--
-- Last updated: 2026-12-17
-- =============================================================================

SET NAMES utf8mb4;
SET time_zone = '+03:00';
SET @OLD_FOREIGN_KEY_CHECKS = @@FOREIGN_KEY_CHECKS;
SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------------------------------
-- 1. Drop legacy permission catalog (runtime RBAC is config-only now)
--    Removes 3 tables â†’ production count should match localhost (~197).
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS `user_permissions`;
DROP TABLE IF EXISTS `role_permissions`;
DROP TABLE IF EXISTS `permissions`;

-- -----------------------------------------------------------------------------
-- 2. Invited staff: department not auto-assigned until HR links them
--    production.sql only ADD COLUMN; cannot change NOT NULL â†’ NULL on existing column.
-- -----------------------------------------------------------------------------
ALTER TABLE `staff` MODIFY COLUMN `department_id` bigint(20) unsigned NULL DEFAULT NULL;

-- Clear auto-assigned HR departments on provisional invite staff (no role department yet).
UPDATE `staff` s
INNER JOIN `users` u ON u.staff_id = s.id
SET s.department_id = NULL
WHERE s.employment_status = 'onboarding'
  AND s.job_title = 'Pending assignment'
  AND NOT EXISTS (
      SELECT 1 FROM `user_roles` ur
      WHERE ur.user_id = u.id AND ur.department_id IS NOT NULL
  );


-- -----------------------------------------------------------------------------
-- 3. Staff profile update prompts (HR / ICT request employee profile updates)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `staff_profile_update_prompts` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `staff_id` bigint(20) unsigned NOT NULL,
    `requested_by_user_id` bigint(20) unsigned DEFAULT NULL,
    `requested_via_module` varchar(32) NOT NULL DEFAULT 'hr',
    `requested_fields` json NOT NULL,
    `notes` text DEFAULT NULL,
    `token` varchar(64) NOT NULL,
    `status` varchar(32) NOT NULL DEFAULT 'pending',
    `emailed_at` timestamp NULL DEFAULT NULL,
    `fulfilled_at` timestamp NULL DEFAULT NULL,
    `expires_at` timestamp NULL DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `staff_profile_update_prompts_token_unique` (`token`),
    KEY `staff_profile_update_prompts_staff_id_status_index` (`staff_id`, `status`),
    KEY `staff_profile_update_prompts_staff_id_foreign` (`staff_id`),
    KEY `staff_profile_update_prompts_requested_by_user_id_foreign` (`requested_by_user_id`),
    CONSTRAINT `staff_profile_update_prompts_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE,
    CONSTRAINT `staff_profile_update_prompts_requested_by_user_id_foreign` FOREIGN KEY (`requested_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4. Add super_admin user type (platform operators without HR staff records)
-- -----------------------------------------------------------------------------
ALTER TABLE `users` MODIFY COLUMN `user_type` ENUM('student', 'staff', 'admin', 'external', 'super_admin') NOT NULL DEFAULT 'student';

UPDATE `users` u
INNER JOIN `user_roles` ur ON ur.user_id = u.id
INNER JOIN `roles` r ON r.id = ur.role_id
SET u.user_type = 'super_admin'
WHERE r.role_name = 'Super Admin' AND u.user_type = 'admin';

-- -----------------------------------------------------------------------------
-- 5. Retire legacy "Dean" role â†’ academics "Dean of Students"
-- -----------------------------------------------------------------------------
UPDATE `roles`
SET
    `display_name` = 'Dean of Students',
    `description` = 'Administrator who oversees student services, campus life, counseling, and student discipline; responds to student issues.',
    `module_key` = 'academics',
    `role_category` = 'academic'
WHERE `role_name` = 'Dean of Students';

INSERT INTO `user_roles` (`user_id`, `role_id`, `department_id`, `campus_id`, `assigned_at`, `assigned_by`, `expires_at`)
SELECT ur.`user_id`, dos.`id`, ur.`department_id`, ur.`campus_id`, ur.`assigned_at`, ur.`assigned_by`, ur.`expires_at`
FROM `user_roles` ur
INNER JOIN `roles` dean ON dean.`id` = ur.`role_id` AND dean.`role_name` = 'Dean'
INNER JOIN `roles` dos ON dos.`role_name` = 'Dean of Students'
WHERE NOT EXISTS (
    SELECT 1 FROM `user_roles` ur2
    WHERE ur2.`user_id` = ur.`user_id`
      AND ur2.`role_id` = dos.`id`
      AND (ur2.`department_id` <=> ur.`department_id`)
      AND (ur2.`campus_id` <=> ur.`campus_id`)
);

DELETE ur FROM `user_roles` ur
INNER JOIN `roles` dean ON dean.`id` = ur.`role_id` AND dean.`role_name` = 'Dean';

DELETE FROM `roles` WHERE `role_name` = 'Dean';

-- -----------------------------------------------------------------------------
-- 6. Campus type: sub_county_hub â†’ campus (UI labels: Main, Campus, Community College)
-- -----------------------------------------------------------------------------
UPDATE `campuses` SET `campus_type` = 'campus' WHERE `campus_type` = 'sub_county_hub';

-- -----------------------------------------------------------------------------
-- 7. Applicant academic qualification fields (KCSE grade, year, previous institution)
-- -----------------------------------------------------------------------------
ALTER TABLE `applicants`
    ADD COLUMN IF NOT EXISTS `kcse_grade` VARCHAR(20) NULL AFTER `entry_qualification`,
    ADD COLUMN IF NOT EXISTS `kcse_year` SMALLINT UNSIGNED NULL AFTER `kcse_grade`,
    ADD COLUMN IF NOT EXISTS `previous_institution` VARCHAR(200) NULL AFTER `kcse_year`;

-- -----------------------------------------------------------------------------
-- 8. Student registration numbers: prefix must be TICH (not campus code)
-- -----------------------------------------------------------------------------
UPDATE `students`
SET `registration_number` = CONCAT('TICH', SUBSTRING(`registration_number`, LOCATE('/', `registration_number`)))
WHERE `registration_number` NOT LIKE 'TICH/%'
  AND `registration_number` LIKE '%/%';

-- latest patch


-- -----------------------------------------------------------------------------
-- 9. Unit learning content (2026_09_03_000001_create_unit_contents_table)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `unit_contents` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `unit_id` bigint(20) unsigned NOT NULL,
    `unit_allocation_id` bigint(20) unsigned DEFAULT NULL,
    `created_by` bigint(20) unsigned NOT NULL,
    `title` varchar(300) NOT NULL,
    `content_type` varchar(50) NOT NULL DEFAULT 'lesson_note',
    `content_text` text DEFAULT NULL,
    `file_path` varchar(255) DEFAULT NULL,
    `original_filename` varchar(255) DEFAULT NULL,
    `mime_type` varchar(255) DEFAULT NULL,
    `file_size` int(11) DEFAULT NULL,
    `external_url` varchar(255) DEFAULT NULL,
    `status` varchar(50) NOT NULL DEFAULT 'draft',
    `published_at` datetime DEFAULT NULL,
    `available_from` datetime DEFAULT NULL,
    `available_until` datetime DEFAULT NULL,
    `display_order` int(11) NOT NULL DEFAULT 0,
    `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `unit_contents_unit_id_status_display_order_index` (`unit_id`, `status`, `display_order`),
    KEY `unit_contents_unit_allocation_id_foreign` (`unit_allocation_id`),
    KEY `unit_contents_created_by_foreign` (`created_by`),
    CONSTRAINT `unit_contents_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`),
    CONSTRAINT `unit_contents_unit_allocation_id_foreign` FOREIGN KEY (`unit_allocation_id`) REFERENCES `unit_allocations` (`id`) ON DELETE SET NULL,
    CONSTRAINT `unit_contents_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `staff` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 10. Assignments + submissions (2026_09_03_000002_create_assignments_tables)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `assignments` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `unit_id` bigint(20) unsigned NOT NULL,
    `unit_allocation_id` bigint(20) unsigned NOT NULL,
    `semester_id` bigint(20) unsigned NOT NULL,
    `created_by` bigint(20) unsigned NOT NULL,
    `title` varchar(300) NOT NULL,
    `description` text DEFAULT NULL,
    `instructions` text DEFAULT NULL,
    `attachment_path` varchar(255) DEFAULT NULL,
    `attachment_filename` varchar(255) DEFAULT NULL,
    `mime_type` varchar(255) DEFAULT NULL,
    `file_size` int(11) DEFAULT NULL,
    `max_score` decimal(6,2) NOT NULL DEFAULT 100.00,
    `due_date` datetime DEFAULT NULL,
    `allow_late_submission` tinyint(1) NOT NULL DEFAULT 0,
    `status` varchar(50) NOT NULL DEFAULT 'draft',
    `published_at` datetime DEFAULT NULL,
    `available_from` datetime DEFAULT NULL,
    `submission_instructions` text DEFAULT NULL,
    `display_order` int(11) NOT NULL DEFAULT 0,
    `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `assignments_unit_allocation_id_status_due_date_index` (`unit_allocation_id`, `status`, `due_date`),
    KEY `assignments_unit_id_foreign` (`unit_id`),
    KEY `assignments_semester_id_foreign` (`semester_id`),
    KEY `assignments_created_by_foreign` (`created_by`),
    CONSTRAINT `assignments_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`),
    CONSTRAINT `assignments_unit_allocation_id_foreign` FOREIGN KEY (`unit_allocation_id`) REFERENCES `unit_allocations` (`id`),
    CONSTRAINT `assignments_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`),
    CONSTRAINT `assignments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `staff` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `assignment_submissions` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `assignment_id` bigint(20) unsigned NOT NULL,
    `student_id` bigint(20) unsigned NOT NULL,
    `submission_text` text DEFAULT NULL,
    `attachment_path` varchar(255) DEFAULT NULL,
    `attachment_filename` varchar(255) DEFAULT NULL,
    `mime_type` varchar(255) DEFAULT NULL,
    `file_size` int(11) DEFAULT NULL,
    `submitted_at` datetime DEFAULT NULL,
    `grade` decimal(6,2) DEFAULT NULL,
    `feedback` text DEFAULT NULL,
    `graded_by` bigint(20) unsigned DEFAULT NULL,
    `graded_at` datetime DEFAULT NULL,
    `status` varchar(50) NOT NULL DEFAULT 'pending',
    `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `assignment_sub_unique` (`assignment_id`, `student_id`),
    KEY `assignment_submissions_student_id_status_index` (`student_id`, `status`),
    KEY `assignment_submissions_graded_by_foreign` (`graded_by`),
    CONSTRAINT `assignment_submissions_assignment_id_foreign` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`) ON DELETE CASCADE,
    CONSTRAINT `assignment_submissions_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`),
    CONSTRAINT `assignment_submissions_graded_by_foreign` FOREIGN KEY (`graded_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 11. CAT time windows on objective assessments (2026_09_03_000003)
-- -----------------------------------------------------------------------------
ALTER TABLE `objective_assessments`
    ADD COLUMN IF NOT EXISTS `time_limit_minutes` int(11) DEFAULT NULL AFTER `max_score`,
    ADD COLUMN IF NOT EXISTS `available_from` datetime DEFAULT NULL AFTER `time_limit_minutes`,
    ADD COLUMN IF NOT EXISTS `available_until` datetime DEFAULT NULL AFTER `available_from`,
    ADD COLUMN IF NOT EXISTS `show_results_immediately` tinyint(1) NOT NULL DEFAULT 1 AFTER `available_until`,
    ADD COLUMN IF NOT EXISTS `allow_multiple_attempts` tinyint(1) NOT NULL DEFAULT 0 AFTER `show_results_immediately`,
    ADD COLUMN IF NOT EXISTS `max_attempts` smallint(5) unsigned DEFAULT NULL AFTER `allow_multiple_attempts`,
    ADD COLUMN IF NOT EXISTS `student_started_at` datetime DEFAULT NULL AFTER `max_attempts`,
    ADD COLUMN IF NOT EXISTS `student_submitted_at` datetime DEFAULT NULL AFTER `student_started_at`,
    ADD COLUMN IF NOT EXISTS `time_taken_seconds` int(11) DEFAULT NULL AFTER `student_submitted_at`;

-- -----------------------------------------------------------------------------
-- 12. CAT submission tracking on objective submissions (2026_09_03_000004)
-- -----------------------------------------------------------------------------
ALTER TABLE `objective_submissions`
    ADD COLUMN IF NOT EXISTS `student_started_at` datetime DEFAULT NULL AFTER `updated_at`,
    ADD COLUMN IF NOT EXISTS `student_submitted_at` datetime DEFAULT NULL AFTER `student_started_at`,
    ADD COLUMN IF NOT EXISTS `time_taken_seconds` int(11) DEFAULT NULL AFTER `student_submitted_at`,
    ADD COLUMN IF NOT EXISTS `attempt_number` smallint(5) unsigned NOT NULL DEFAULT 1 AFTER `time_taken_seconds`;

-- -----------------------------------------------------------------------------
-- 13. Student portal capability tables (2026_09_04_100000)
-- -----------------------------------------------------------------------------
ALTER TABLE `applicants`
    ADD COLUMN IF NOT EXISTS `nationality` varchar(100) DEFAULT NULL AFTER `gender`,
    ADD COLUMN IF NOT EXISTS `postal_address` varchar(255) DEFAULT NULL AFTER `home_county`;

CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
    `email` varchar(255) NOT NULL,
    `token` varchar(255) NOT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_reset_attempts` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `email` varchar(191) NOT NULL,
    `user_id` bigint(20) unsigned DEFAULT NULL,
    `ip_address` varchar(45) DEFAULT NULL,
    `status` varchar(30) NOT NULL DEFAULT 'sent',
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `password_reset_attempts_email_index` (`email`),
    KEY `password_reset_attempts_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_reset_escalations` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `user_id` bigint(20) unsigned DEFAULT NULL,
    `email` varchar(191) NOT NULL,
    `status` varchar(30) NOT NULL DEFAULT 'open',
    `attempt_count` smallint(5) unsigned NOT NULL DEFAULT 0,
    `notes` text DEFAULT NULL,
    `resolved_by_user_id` bigint(20) unsigned DEFAULT NULL,
    `resolved_at` timestamp NULL DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `password_reset_escalations_user_id_index` (`user_id`),
    KEY `password_reset_escalations_email_index` (`email`),
    KEY `password_reset_escalations_resolved_by_user_id_foreign` (`resolved_by_user_id`),
    CONSTRAINT `password_reset_escalations_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `password_reset_escalations_resolved_by_user_id_foreign` FOREIGN KEY (`resolved_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `student_profile_change_requests` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `student_id` bigint(20) unsigned NOT NULL,
    `requested_by_user_id` bigint(20) unsigned NOT NULL,
    `request_type` varchar(50) NOT NULL DEFAULT 'profile_update',
    `status` varchar(30) NOT NULL DEFAULT 'pending',
    `current_snapshot` json DEFAULT NULL,
    `proposed_changes` json NOT NULL,
    `attachment_path` varchar(500) DEFAULT NULL,
    `student_notes` text DEFAULT NULL,
    `reviewer_notes` text DEFAULT NULL,
    `rejection_reason` text DEFAULT NULL,
    `reviewed_by_user_id` bigint(20) unsigned DEFAULT NULL,
    `reviewed_at` timestamp NULL DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `student_profile_change_requests_student_id_status_index` (`student_id`, `status`),
    KEY `student_profile_change_requests_status_created_at_index` (`status`, `created_at`),
    KEY `student_profile_change_requests_requested_by_user_id_foreign` (`requested_by_user_id`),
    KEY `student_profile_change_requests_reviewed_by_user_id_foreign` (`reviewed_by_user_id`),
    CONSTRAINT `student_profile_change_requests_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
    CONSTRAINT `student_profile_change_requests_requested_by_user_id_foreign` FOREIGN KEY (`requested_by_user_id`) REFERENCES `users` (`id`),
    CONSTRAINT `student_profile_change_requests_reviewed_by_user_id_foreign` FOREIGN KEY (`reviewed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `student_transcript_requests` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `student_id` bigint(20) unsigned NOT NULL,
    `requested_by_user_id` bigint(20) unsigned NOT NULL,
    `status` varchar(30) NOT NULL DEFAULT 'pending',
    `delivery_method` varchar(30) NOT NULL DEFAULT 'download',
    `student_notes` text DEFAULT NULL,
    `registrar_notes` text DEFAULT NULL,
    `issued_document_path` varchar(500) DEFAULT NULL,
    `reviewed_by_user_id` bigint(20) unsigned DEFAULT NULL,
    `reviewed_at` timestamp NULL DEFAULT NULL,
    `issued_at` timestamp NULL DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `student_transcript_requests_status_created_at_index` (`status`, `created_at`),
    KEY `student_transcript_requests_student_id_foreign` (`student_id`),
    KEY `student_transcript_requests_requested_by_user_id_foreign` (`requested_by_user_id`),
    KEY `student_transcript_requests_reviewed_by_user_id_foreign` (`reviewed_by_user_id`),
    CONSTRAINT `student_transcript_requests_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
    CONSTRAINT `student_transcript_requests_requested_by_user_id_foreign` FOREIGN KEY (`requested_by_user_id`) REFERENCES `users` (`id`),
    CONSTRAINT `student_transcript_requests_reviewed_by_user_id_foreign` FOREIGN KEY (`reviewed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `student_lifecycle_requests` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `student_id` bigint(20) unsigned NOT NULL,
    `requested_by_user_id` bigint(20) unsigned NOT NULL,
    `request_type` varchar(50) NOT NULL,
    `status` varchar(30) NOT NULL DEFAULT 'pending',
    `registrar_status` varchar(30) NOT NULL DEFAULT 'pending',
    `dean_status` varchar(30) NOT NULL DEFAULT 'pending',
    `effective_date` date DEFAULT NULL,
    `deferment_months` smallint(5) unsigned DEFAULT NULL,
    `reason` text DEFAULT NULL,
    `attachments` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`attachments`)),
    `reviewer_notes` text DEFAULT NULL,
    `registrar_notes` text DEFAULT NULL,
    `dean_notes` text DEFAULT NULL,
    `reviewed_by_user_id` bigint(20) unsigned DEFAULT NULL,
    `registrar_reviewed_by_user_id` bigint(20) unsigned DEFAULT NULL,
    `dean_reviewed_by_user_id` bigint(20) unsigned DEFAULT NULL,
    `reviewed_at` timestamp NULL DEFAULT NULL,
    `registrar_reviewed_at` timestamp NULL DEFAULT NULL,
    `dean_reviewed_at` timestamp NULL DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `student_lifecycle_requests_student_id_status_index` (`student_id`, `status`),
    KEY `student_lifecycle_requests_requested_by_user_id_foreign` (`requested_by_user_id`),
    KEY `student_lifecycle_requests_reviewed_by_user_id_foreign` (`reviewed_by_user_id`),
    KEY `student_lifecycle_requests_registrar_reviewed_by_user_id_foreign` (`registrar_reviewed_by_user_id`),
    KEY `student_lifecycle_requests_dean_reviewed_by_user_id_foreign` (`dean_reviewed_by_user_id`),
    CONSTRAINT `student_lifecycle_requests_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
    CONSTRAINT `student_lifecycle_requests_requested_by_user_id_foreign` FOREIGN KEY (`requested_by_user_id`) REFERENCES `users` (`id`),
    CONSTRAINT `student_lifecycle_requests_reviewed_by_user_id_foreign` FOREIGN KEY (`reviewed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `student_lifecycle_requests_registrar_reviewed_by_user_id_foreign` FOREIGN KEY (`registrar_reviewed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `student_lifecycle_requests_dean_reviewed_by_user_id_foreign` FOREIGN KEY (`dean_reviewed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `course_evaluation_windows` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `title` varchar(191) NOT NULL,
    `semester_id` bigint(20) unsigned DEFAULT NULL,
    `opens_at` datetime NOT NULL,
    `closes_at` datetime NOT NULL,
    `is_active` tinyint(1) NOT NULL DEFAULT 1,
    `created_by_user_id` bigint(20) unsigned DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `course_evaluation_windows_semester_id_index` (`semester_id`),
    KEY `course_evaluation_windows_created_by_user_id_foreign` (`created_by_user_id`),
    CONSTRAINT `course_evaluation_windows_created_by_user_id_foreign` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `course_evaluations` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `window_id` bigint(20) unsigned NOT NULL,
    `student_id` bigint(20) unsigned NOT NULL,
    `unit_id` bigint(20) unsigned DEFAULT NULL,
    `staff_id` bigint(20) unsigned DEFAULT NULL,
    `rating` tinyint(3) unsigned DEFAULT NULL,
    `responses` json DEFAULT NULL,
    `comments` text DEFAULT NULL,
    `submitted_at` timestamp NULL DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `course_eval_unique` (`window_id`, `student_id`, `unit_id`),
    KEY `course_evaluations_student_id_foreign` (`student_id`),
    CONSTRAINT `course_evaluations_window_id_foreign` FOREIGN KEY (`window_id`) REFERENCES `course_evaluation_windows` (`id`) ON DELETE CASCADE,
    CONSTRAINT `course_evaluations_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `student_document_requests` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `student_id` bigint(20) unsigned NOT NULL,
    `requested_by_user_id` bigint(20) unsigned NOT NULL,
    `document_type` varchar(80) NOT NULL,
    `status` varchar(30) NOT NULL DEFAULT 'pending',
    `student_notes` text DEFAULT NULL,
    `reviewer_notes` text DEFAULT NULL,
    `issued_document_path` varchar(500) DEFAULT NULL,
    `reviewed_by_user_id` bigint(20) unsigned DEFAULT NULL,
    `reviewed_at` timestamp NULL DEFAULT NULL,
    `issued_at` timestamp NULL DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `student_document_requests_status_created_at_index` (`status`, `created_at`),
    KEY `student_document_requests_student_id_foreign` (`student_id`),
    KEY `student_document_requests_requested_by_user_id_foreign` (`requested_by_user_id`),
    KEY `student_document_requests_reviewed_by_user_id_foreign` (`reviewed_by_user_id`),
    CONSTRAINT `student_document_requests_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
    CONSTRAINT `student_document_requests_requested_by_user_id_foreign` FOREIGN KEY (`requested_by_user_id`) REFERENCES `users` (`id`),
    CONSTRAINT `student_document_requests_reviewed_by_user_id_foreign` FOREIGN KEY (`reviewed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `student_clearance_items` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `student_id` bigint(20) unsigned NOT NULL,
    `department_key` varchar(50) NOT NULL,
    `label` varchar(120) NOT NULL,
    `status` varchar(30) NOT NULL DEFAULT 'pending',
    `notes` text DEFAULT NULL,
    `cleared_by_user_id` bigint(20) unsigned DEFAULT NULL,
    `cleared_at` timestamp NULL DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `student_clearance_items_student_id_department_key_unique` (`student_id`, `department_key`),
    KEY `student_clearance_items_cleared_by_user_id_foreign` (`cleared_by_user_id`),
    CONSTRAINT `student_clearance_items_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
    CONSTRAINT `student_clearance_items_cleared_by_user_id_foreign` FOREIGN KEY (`cleared_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `student_notifications` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `student_id` bigint(20) unsigned NOT NULL,
    `category` varchar(50) NOT NULL DEFAULT 'general',
    `title` varchar(191) NOT NULL,
    `body` text DEFAULT NULL,
    `action_url` varchar(500) DEFAULT NULL,
    `read_at` timestamp NULL DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `student_notifications_student_id_index` (`student_id`),
    KEY `student_notifications_student_id_read_at_index` (`student_id`, `read_at`),
    CONSTRAINT `student_notifications_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 14. Special / supplementary exam sitting request enhancements
--     (2026_09_04_120000_enhance_exam_sitting_requests)
-- -----------------------------------------------------------------------------
ALTER TABLE `special_exam_requests`
    MODIFY COLUMN `exam_result_id` bigint(20) unsigned NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `unit_id` bigint(20) unsigned NULL DEFAULT NULL AFTER `exam_result_id`,
    ADD COLUMN IF NOT EXISTS `semester_id` bigint(20) unsigned NULL DEFAULT NULL AFTER `unit_id`,
    ADD COLUMN IF NOT EXISTS `student_notes` text NULL DEFAULT NULL AFTER `reason`,
    ADD COLUMN IF NOT EXISTS `reviewed_notes` text NULL DEFAULT NULL AFTER `reviewed_at`;

ALTER TABLE `supplementary_requests`
    MODIFY COLUMN `exam_result_id` bigint(20) unsigned NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `unit_id` bigint(20) unsigned NULL DEFAULT NULL AFTER `exam_result_id`,
    ADD COLUMN IF NOT EXISTS `semester_id` bigint(20) unsigned NULL DEFAULT NULL AFTER `unit_id`,
    ADD COLUMN IF NOT EXISTS `student_notes` text NULL DEFAULT NULL AFTER `application_status`,
    ADD COLUMN IF NOT EXISTS `reviewed_by` bigint(20) unsigned NULL DEFAULT NULL AFTER `student_notes`,
    ADD COLUMN IF NOT EXISTS `reviewed_at` datetime NULL DEFAULT NULL AFTER `reviewed_by`,
    ADD COLUMN IF NOT EXISTS `reviewed_notes` text NULL DEFAULT NULL AFTER `reviewed_at`;

-- Indexes / FKs (ignore errors if already present when re-run without IF NOT EXISTS helpers)
SET @tich_fk_sql := (
    SELECT IF(
        EXISTS(
            SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
            WHERE CONSTRAINT_SCHEMA = DATABASE()
              AND TABLE_NAME = 'special_exam_requests'
              AND CONSTRAINT_NAME = 'special_exam_requests_unit_id_foreign'
        ),
        'SELECT 1',
        'ALTER TABLE `special_exam_requests` ADD CONSTRAINT `special_exam_requests_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON DELETE SET NULL'
    )
);
PREPARE tich_fk_stmt FROM @tich_fk_sql; EXECUTE tich_fk_stmt; DEALLOCATE PREPARE tich_fk_stmt;

SET @tich_fk_sql := (
    SELECT IF(
        EXISTS(
            SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
            WHERE CONSTRAINT_SCHEMA = DATABASE()
              AND TABLE_NAME = 'special_exam_requests'
              AND CONSTRAINT_NAME = 'special_exam_requests_semester_id_foreign'
        ),
        'SELECT 1',
        'ALTER TABLE `special_exam_requests` ADD CONSTRAINT `special_exam_requests_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE SET NULL'
    )
);
PREPARE tich_fk_stmt FROM @tich_fk_sql; EXECUTE tich_fk_stmt; DEALLOCATE PREPARE tich_fk_stmt;

SET @tich_fk_sql := (
    SELECT IF(
        EXISTS(
            SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
            WHERE CONSTRAINT_SCHEMA = DATABASE()
              AND TABLE_NAME = 'supplementary_requests'
              AND CONSTRAINT_NAME = 'supplementary_requests_unit_id_foreign'
        ),
        'SELECT 1',
        'ALTER TABLE `supplementary_requests` ADD CONSTRAINT `supplementary_requests_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON DELETE SET NULL'
    )
);
PREPARE tich_fk_stmt FROM @tich_fk_sql; EXECUTE tich_fk_stmt; DEALLOCATE PREPARE tich_fk_stmt;

SET @tich_fk_sql := (
    SELECT IF(
        EXISTS(
            SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
            WHERE CONSTRAINT_SCHEMA = DATABASE()
              AND TABLE_NAME = 'supplementary_requests'
              AND CONSTRAINT_NAME = 'supplementary_requests_semester_id_foreign'
        ),
        'SELECT 1',
        'ALTER TABLE `supplementary_requests` ADD CONSTRAINT `supplementary_requests_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE SET NULL'
    )
);
PREPARE tich_fk_stmt FROM @tich_fk_sql; EXECUTE tich_fk_stmt; DEALLOCATE PREPARE tich_fk_stmt;

SET @tich_fk_sql := (
    SELECT IF(
        EXISTS(
            SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
            WHERE CONSTRAINT_SCHEMA = DATABASE()
              AND TABLE_NAME = 'supplementary_requests'
              AND CONSTRAINT_NAME = 'supplementary_requests_reviewed_by_foreign'
        ),
        'SELECT 1',
        'ALTER TABLE `supplementary_requests` ADD CONSTRAINT `supplementary_requests_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL'
    )
);
PREPARE tich_fk_stmt FROM @tich_fk_sql; EXECUTE tich_fk_stmt; DEALLOCATE PREPARE tich_fk_stmt;

-- -----------------------------------------------------------------------------
-- 15. Deferment dual-approval + attachments
--     (2026_09_04_220000_enhance_deferment_and_exam_request_reviews)
-- -----------------------------------------------------------------------------
ALTER TABLE `student_lifecycle_requests`
    ADD COLUMN IF NOT EXISTS `registrar_status` varchar(30) NOT NULL DEFAULT 'pending' AFTER `status`,
    ADD COLUMN IF NOT EXISTS `dean_status` varchar(30) NOT NULL DEFAULT 'pending' AFTER `registrar_status`,
    ADD COLUMN IF NOT EXISTS `deferment_months` smallint(5) unsigned NULL DEFAULT NULL AFTER `effective_date`,
    ADD COLUMN IF NOT EXISTS `attachments` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NULL DEFAULT NULL CHECK (json_valid(`attachments`)) AFTER `reason`,
    ADD COLUMN IF NOT EXISTS `registrar_notes` text NULL DEFAULT NULL AFTER `reviewer_notes`,
    ADD COLUMN IF NOT EXISTS `dean_notes` text NULL DEFAULT NULL AFTER `registrar_notes`,
    ADD COLUMN IF NOT EXISTS `registrar_reviewed_by_user_id` bigint(20) unsigned NULL DEFAULT NULL AFTER `dean_notes`,
    ADD COLUMN IF NOT EXISTS `dean_reviewed_by_user_id` bigint(20) unsigned NULL DEFAULT NULL AFTER `registrar_reviewed_by_user_id`,
    ADD COLUMN IF NOT EXISTS `registrar_reviewed_at` timestamp NULL DEFAULT NULL AFTER `dean_reviewed_by_user_id`,
    ADD COLUMN IF NOT EXISTS `dean_reviewed_at` timestamp NULL DEFAULT NULL AFTER `registrar_reviewed_at`;

-- Backfill review lanes for existing open deferment rows
UPDATE `student_lifecycle_requests`
SET `registrar_status` = CASE
        WHEN `status` IN ('approved', 'rejected') THEN `status`
        ELSE COALESCE(NULLIF(`registrar_status`, ''), 'pending')
    END,
    `dean_status` = CASE
        WHEN `status` IN ('approved', 'rejected') THEN `status`
        ELSE COALESCE(NULLIF(`dean_status`, ''), 'pending')
    END
WHERE `request_type` = 'deferment';

SET @tich_fk_sql := (
    SELECT IF(
        EXISTS(
            SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
            WHERE CONSTRAINT_SCHEMA = DATABASE()
              AND TABLE_NAME = 'student_lifecycle_requests'
              AND CONSTRAINT_NAME = 'student_lifecycle_requests_registrar_reviewed_by_user_id_foreign'
        ),
        'SELECT 1',
        'ALTER TABLE `student_lifecycle_requests` ADD CONSTRAINT `student_lifecycle_requests_registrar_reviewed_by_user_id_foreign` FOREIGN KEY (`registrar_reviewed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL'
    )
);
PREPARE tich_fk_stmt FROM @tich_fk_sql; EXECUTE tich_fk_stmt; DEALLOCATE PREPARE tich_fk_stmt;

SET @tich_fk_sql := (
    SELECT IF(
        EXISTS(
            SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
            WHERE CONSTRAINT_SCHEMA = DATABASE()
              AND TABLE_NAME = 'student_lifecycle_requests'
              AND CONSTRAINT_NAME = 'student_lifecycle_requests_dean_reviewed_by_user_id_foreign'
        ),
        'SELECT 1',
        'ALTER TABLE `student_lifecycle_requests` ADD CONSTRAINT `student_lifecycle_requests_dean_reviewed_by_user_id_foreign` FOREIGN KEY (`dean_reviewed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL'
    )
);
PREPARE tich_fk_stmt FROM @tich_fk_sql; EXECUTE tich_fk_stmt; DEALLOCATE PREPARE tich_fk_stmt;

-- -----------------------------------------------------------------------------
-- 16. In-app notification deep links
--     (2026_09_05_140000_add_action_url_to_notifications_table)
-- -----------------------------------------------------------------------------
ALTER TABLE `notifications`
    ADD COLUMN IF NOT EXISTS `action_url` varchar(500) NULL DEFAULT NULL AFTER `related_entity_id`;

-- -----------------------------------------------------------------------------
-- 17. Legal CMS pages (Privacy Policy & Terms and Conditions)
--     (2026_09_07_120000_create_cms_pages_table)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cms_pages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(100) NOT NULL,
  `title` varchar(300) NOT NULL,
  `body` longtext NOT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'draft',
  `published_at` datetime DEFAULT NULL,
  `seo_meta_title` varchar(300) DEFAULT NULL,
  `seo_meta_description` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cms_pages_slug_unique` (`slug`),
  KEY `cms_pages_created_by_foreign` (`created_by`),
  KEY `cms_pages_updated_by_foreign` (`updated_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @tich_fk_sql := (
    SELECT IF(
        EXISTS(
            SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
            WHERE CONSTRAINT_SCHEMA = DATABASE()
              AND TABLE_NAME = 'cms_pages'
              AND CONSTRAINT_NAME = 'cms_pages_created_by_foreign'
        ),
        'SELECT 1',
        'ALTER TABLE `cms_pages` ADD CONSTRAINT `cms_pages_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL'
    )
);
PREPARE tich_fk_stmt FROM @tich_fk_sql; EXECUTE tich_fk_stmt; DEALLOCATE PREPARE tich_fk_stmt;

SET @tich_fk_sql := (
    SELECT IF(
        EXISTS(
            SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
            WHERE CONSTRAINT_SCHEMA = DATABASE()
              AND TABLE_NAME = 'cms_pages'
              AND CONSTRAINT_NAME = 'cms_pages_updated_by_foreign'
        ),
        'SELECT 1',
        'ALTER TABLE `cms_pages` ADD CONSTRAINT `cms_pages_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL'
    )
);
PREPARE tich_fk_stmt FROM @tich_fk_sql; EXECUTE tich_fk_stmt; DEALLOCATE PREPARE tich_fk_stmt;

INSERT INTO `cms_pages` (`slug`, `title`, `body`, `status`, `published_at`, `seo_meta_title`, `seo_meta_description`, `created_at`, `updated_at`)
SELECT * FROM (
    SELECT
        'privacy' AS `slug`,
        'Privacy Policy' AS `title`,
        '<p>This Privacy Policy explains how TICH in Africa collects, uses, and protects personal information when you use our website and institutional platforms.</p><p>We collect information you provide during applications, registration, onboarding, and account use. We use that information to deliver education services, manage admissions and employment processes, communicate with you, and meet legal obligations.</p><p>We do not sell personal data. Access is limited to authorised staff and service providers who need it to support institutional operations. You may contact us to request access to or correction of your personal information where applicable.</p><p>This policy may be updated from time to time. The version published on this page is the current version.</p>' AS `body`,
        'published' AS `status`,
        NOW() AS `published_at`,
        'Privacy Policy' AS `seo_meta_title`,
        'How TICH in Africa collects, uses, and protects personal information.' AS `seo_meta_description`,
        NOW() AS `created_at`,
        NOW() AS `updated_at`
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM `cms_pages` WHERE `slug` = 'privacy');

INSERT INTO `cms_pages` (`slug`, `title`, `body`, `status`, `published_at`, `seo_meta_title`, `seo_meta_description`, `created_at`, `updated_at`)
SELECT * FROM (
    SELECT
        'terms' AS `slug`,
        'Terms and Conditions' AS `title`,
        '<p>These Terms and Conditions govern your use of the TICH in Africa website and institutional platforms, including applications, student and staff portals, and related online services.</p><p>By creating an account, completing onboarding, or submitting an application, you agree to provide accurate information and to use the platform only for lawful institutional purposes.</p><p>Accounts and access credentials are personal. You are responsible for keeping them secure and for activity under your account. Content and materials on the platform remain the property of TICH in Africa or their respective owners.</p><p>We may update these terms periodically. Continued use of the platform after updates constitutes acceptance of the revised terms.</p>' AS `body`,
        'published' AS `status`,
        NOW() AS `published_at`,
        'Terms and Conditions' AS `seo_meta_title`,
        'Terms governing use of TICH in Africa websites and institutional platforms.' AS `seo_meta_description`,
        NOW() AS `created_at`,
        NOW() AS `updated_at`
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM `cms_pages` WHERE `slug` = 'terms');

-- -----------------------------------------------------------------------------
-- 18. QA assessment lifecycle + capacity building registry
--     (2026_09_07_140000_enhance_qa_plans_and_capacity_sessions)
-- -----------------------------------------------------------------------------
ALTER TABLE `qa_plans`
    ADD COLUMN IF NOT EXISTS `description` text NULL DEFAULT NULL AFTER `plan_name`,
    ADD COLUMN IF NOT EXISTS `instructions` text NULL DEFAULT NULL AFTER `description`,
    ADD COLUMN IF NOT EXISTS `due_at` datetime NULL DEFAULT NULL AFTER `period_end`,
    ADD COLUMN IF NOT EXISTS `pass_threshold` decimal(5,2) NOT NULL DEFAULT 70.00 AFTER `due_at`,
    ADD COLUMN IF NOT EXISTS `dispatched_at` datetime NULL DEFAULT NULL AFTER `deployed_at`,
    ADD COLUMN IF NOT EXISTS `compiled_at` datetime NULL DEFAULT NULL AFTER `dispatched_at`,
    ADD COLUMN IF NOT EXISTS `created_by` bigint(20) unsigned NULL DEFAULT NULL AFTER `compiled_at`;

ALTER TABLE `qa_plans`
    MODIFY COLUMN `deployed_by` bigint(20) unsigned NULL DEFAULT NULL,
    MODIFY COLUMN `deployed_at` datetime NULL DEFAULT NULL,
    MODIFY COLUMN `status` varchar(50) NOT NULL DEFAULT 'draft';

SET @tich_fk_sql := (
    SELECT IF(
        EXISTS(
            SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
            WHERE CONSTRAINT_SCHEMA = DATABASE()
              AND TABLE_NAME = 'qa_plans'
              AND CONSTRAINT_NAME = 'qa_plans_created_by_foreign'
        ),
        'SELECT 1',
        'ALTER TABLE `qa_plans` ADD CONSTRAINT `qa_plans_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL'
    )
);
PREPARE tich_fk_stmt FROM @tich_fk_sql; EXECUTE tich_fk_stmt; DEALLOCATE PREPARE tich_fk_stmt;

CREATE TABLE IF NOT EXISTS `qa_capacity_sessions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(300) NOT NULL,
  `description` text DEFAULT NULL,
  `scheduled_at` datetime DEFAULT NULL,
  `audience` varchar(300) DEFAULT NULL,
  `location` varchar(300) DEFAULT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'scheduled',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `qa_capacity_sessions_created_by_foreign` (`created_by`),
  CONSTRAINT `qa_capacity_sessions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 19. Monitoring & Evaluation module
--     (2026_09_08_100000_create_monitoring_evaluation_tables)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `me_policies` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fiscal_year` varchar(20) NOT NULL,
  `title` varchar(300) NOT NULL,
  `version` varchar(50) DEFAULT NULL,
  `file_path` varchar(500) NOT NULL,
  `description` text DEFAULT NULL,
  `effective_date` date DEFAULT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'draft',
  `uploaded_by` bigint(20) unsigned DEFAULT NULL,
  `uploaded_at` datetime NOT NULL DEFAULT current_timestamp(),
  `published_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `me_policies_fiscal_year_status_index` (`fiscal_year`,`status`),
  KEY `me_policies_uploaded_by_foreign` (`uploaded_by`),
  CONSTRAINT `me_policies_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `me_policy_signoffs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `policy_id` bigint(20) unsigned NOT NULL,
  `department_id` bigint(20) unsigned NOT NULL,
  `staff_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `signed_name` varchar(200) NOT NULL,
  `employee_number` varchar(100) DEFAULT NULL,
  `signature` text DEFAULT NULL,
  `ip_address` varchar(64) DEFAULT NULL,
  `signed_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `me_policy_signoffs_unique` (`policy_id`,`department_id`,`staff_id`),
  KEY `me_policy_signoffs_department_id_foreign` (`department_id`),
  KEY `me_policy_signoffs_staff_id_foreign` (`staff_id`),
  KEY `me_policy_signoffs_user_id_foreign` (`user_id`),
  CONSTRAINT `me_policy_signoffs_policy_id_foreign` FOREIGN KEY (`policy_id`) REFERENCES `me_policies` (`id`),
  CONSTRAINT `me_policy_signoffs_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`),
  CONSTRAINT `me_policy_signoffs_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`),
  CONSTRAINT `me_policy_signoffs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `me_technical_plans` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `budget_request_id` bigint(20) unsigned DEFAULT NULL,
  `planning_cycle_id` bigint(20) unsigned DEFAULT NULL,
  `department_id` bigint(20) unsigned NOT NULL,
  `title` varchar(300) NOT NULL,
  `fiscal_year` varchar(20) DEFAULT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'draft',
  `summary` text DEFAULT NULL,
  `submitted_by` bigint(20) unsigned DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `me_reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `me_reviewed_at` datetime DEFAULT NULL,
  `me_notes` text DEFAULT NULL,
  `baseline_locked_by` bigint(20) unsigned DEFAULT NULL,
  `baseline_locked_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `me_technical_plans_department_id_status_index` (`department_id`,`status`),
  KEY `me_technical_plans_budget_request_id_foreign` (`budget_request_id`),
  KEY `me_technical_plans_planning_cycle_id_foreign` (`planning_cycle_id`),
  KEY `me_technical_plans_submitted_by_foreign` (`submitted_by`),
  KEY `me_technical_plans_me_reviewed_by_foreign` (`me_reviewed_by`),
  KEY `me_technical_plans_baseline_locked_by_foreign` (`baseline_locked_by`),
  CONSTRAINT `me_technical_plans_budget_request_id_foreign` FOREIGN KEY (`budget_request_id`) REFERENCES `admin_budget_requests` (`id`) ON DELETE SET NULL,
  CONSTRAINT `me_technical_plans_planning_cycle_id_foreign` FOREIGN KEY (`planning_cycle_id`) REFERENCES `admin_planning_cycles` (`id`) ON DELETE SET NULL,
  CONSTRAINT `me_technical_plans_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`),
  CONSTRAINT `me_technical_plans_submitted_by_foreign` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `me_technical_plans_me_reviewed_by_foreign` FOREIGN KEY (`me_reviewed_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `me_technical_plans_baseline_locked_by_foreign` FOREIGN KEY (`baseline_locked_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `me_plan_outputs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `technical_plan_id` bigint(20) unsigned NOT NULL,
  `output` text NOT NULL,
  `activity` text NOT NULL,
  `costable_item` varchar(500) DEFAULT NULL,
  `planned` decimal(14,2) NOT NULL DEFAULT 0.00,
  `planned_unit` varchar(50) DEFAULT NULL,
  `display_order` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `me_plan_outputs_technical_plan_id_foreign` (`technical_plan_id`),
  CONSTRAINT `me_plan_outputs_technical_plan_id_foreign` FOREIGN KEY (`technical_plan_id`) REFERENCES `me_technical_plans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `me_quarters` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `technical_plan_id` bigint(20) unsigned NOT NULL,
  `quarter_number` tinyint(3) unsigned NOT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'open',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `me_quarters_technical_plan_id_quarter_number_unique` (`technical_plan_id`,`quarter_number`),
  CONSTRAINT `me_quarters_technical_plan_id_foreign` FOREIGN KEY (`technical_plan_id`) REFERENCES `me_technical_plans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `me_quarterly_reports` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `technical_plan_id` bigint(20) unsigned NOT NULL,
  `quarter_id` bigint(20) unsigned NOT NULL,
  `department_id` bigint(20) unsigned NOT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'draft',
  `submitted_by` bigint(20) unsigned DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `me_verified_by` bigint(20) unsigned DEFAULT NULL,
  `me_verified_at` datetime DEFAULT NULL,
  `me_notes` text DEFAULT NULL,
  `ceo_delivered_at` datetime DEFAULT NULL,
  `ceo_reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `ceo_reviewed_at` datetime DEFAULT NULL,
  `ceo_signature` varchar(300) DEFAULT NULL,
  `ceo_notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `me_quarterly_reports_quarter_id_department_id_unique` (`quarter_id`,`department_id`),
  KEY `me_quarterly_reports_technical_plan_id_foreign` (`technical_plan_id`),
  KEY `me_quarterly_reports_department_id_foreign` (`department_id`),
  KEY `me_quarterly_reports_submitted_by_foreign` (`submitted_by`),
  KEY `me_quarterly_reports_me_verified_by_foreign` (`me_verified_by`),
  KEY `me_quarterly_reports_ceo_reviewed_by_foreign` (`ceo_reviewed_by`),
  CONSTRAINT `me_quarterly_reports_technical_plan_id_foreign` FOREIGN KEY (`technical_plan_id`) REFERENCES `me_technical_plans` (`id`),
  CONSTRAINT `me_quarterly_reports_quarter_id_foreign` FOREIGN KEY (`quarter_id`) REFERENCES `me_quarters` (`id`),
  CONSTRAINT `me_quarterly_reports_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`),
  CONSTRAINT `me_quarterly_reports_submitted_by_foreign` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `me_quarterly_reports_me_verified_by_foreign` FOREIGN KEY (`me_verified_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `me_quarterly_reports_ceo_reviewed_by_foreign` FOREIGN KEY (`ceo_reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `me_quarterly_report_lines` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `quarterly_report_id` bigint(20) unsigned NOT NULL,
  `plan_output_id` bigint(20) unsigned DEFAULT NULL,
  `output` text NOT NULL,
  `activity` text NOT NULL,
  `costable_item` varchar(500) DEFAULT NULL,
  `planned` decimal(14,2) NOT NULL DEFAULT 0.00,
  `achieved` decimal(14,2) NOT NULL DEFAULT 0.00,
  `deviation` decimal(14,2) NOT NULL DEFAULT 0.00,
  `display_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `me_quarterly_report_lines_quarterly_report_id_foreign` (`quarterly_report_id`),
  KEY `me_quarterly_report_lines_plan_output_id_foreign` (`plan_output_id`),
  CONSTRAINT `me_quarterly_report_lines_quarterly_report_id_foreign` FOREIGN KEY (`quarterly_report_id`) REFERENCES `me_quarterly_reports` (`id`) ON DELETE CASCADE,
  CONSTRAINT `me_quarterly_report_lines_plan_output_id_foreign` FOREIGN KEY (`plan_output_id`) REFERENCES `me_plan_outputs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `me_department_health_scores` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `department_id` bigint(20) unsigned NOT NULL,
  `fiscal_year` varchar(20) DEFAULT NULL,
  `planning_cycle_id` bigint(20) unsigned DEFAULT NULL,
  `qa_compliance_avg` decimal(5,2) DEFAULT NULL,
  `me_achievement_avg` decimal(5,2) DEFAULT NULL,
  `health_score` decimal(5,2) DEFAULT NULL,
  `health_rating` varchar(50) DEFAULT NULL,
  `calculated_at` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `me_health_dept_year_unique` (`department_id`,`fiscal_year`),
  KEY `me_department_health_scores_planning_cycle_id_foreign` (`planning_cycle_id`),
  CONSTRAINT `me_department_health_scores_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`),
  CONSTRAINT `me_department_health_scores_planning_cycle_id_foreign` FOREIGN KEY (`planning_cycle_id`) REFERENCES `admin_planning_cycles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET time_zone = '+03:00';

-- -----------------------------------------------------------------------------
-- 20. Anonymous student suggestions + supplementary supporting docs
--     (2026_09_08_150000_add_anonymous_suggestions_and_supplementary_docs)
-- -----------------------------------------------------------------------------
SET @db := DATABASE();

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='student_suggestions' AND COLUMN_NAME='is_anonymous'),
    'SELECT 1',
    'ALTER TABLE `student_suggestions` ADD COLUMN `is_anonymous` tinyint(1) NOT NULL DEFAULT 0 AFTER `student_id`'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='supplementary_requests' AND COLUMN_NAME='supporting_docs'),
    'SELECT 1',
    'ALTER TABLE `supplementary_requests` ADD COLUMN `supporting_docs` json DEFAULT NULL AFTER `student_notes`'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -----------------------------------------------------------------------------
-- 21. QA criterion max_score + submission score as integers
--     (2026_09_09_140000_qa_scores_to_integers)
-- -----------------------------------------------------------------------------
UPDATE `qa_audit_checklists` SET `max_score` = ROUND(`max_score`) WHERE `max_score` IS NOT NULL;
ALTER TABLE `qa_audit_checklists` MODIFY `max_score` INT UNSIGNED NOT NULL DEFAULT 100;

UPDATE `qa_department_submissions` SET `score` = ROUND(`score`) WHERE `score` IS NOT NULL;
ALTER TABLE `qa_department_submissions` MODIFY `score` INT UNSIGNED NULL DEFAULT NULL;

SET time_zone = '+03:00';

-- -----------------------------------------------------------------------------
-- 22. M&E policy signoffs: version + role at signature
--     (2026_09_14_000001_add_version_role_to_me_policy_signoffs)
-- -----------------------------------------------------------------------------
SET @db := DATABASE();

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='me_policy_signoffs' AND COLUMN_NAME='policy_version'),
    'SELECT 1',
    'ALTER TABLE `me_policy_signoffs` ADD COLUMN `policy_version` varchar(50) NULL DEFAULT NULL AFTER `policy_id`'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='me_policy_signoffs' AND COLUMN_NAME='signed_role'),
    'SELECT 1',
    'ALTER TABLE `me_policy_signoffs` ADD COLUMN `signed_role` varchar(100) NULL DEFAULT NULL AFTER `policy_version`'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -----------------------------------------------------------------------------
-- 23. Procurement requisitions: item / budget / audit detail columns
--     (2026_09_14_000003_add_requisition_details_to_procurement_requisitions)
-- -----------------------------------------------------------------------------
SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='procurement_requisitions' AND COLUMN_NAME='requested_item'),
    'SELECT 1',
    'ALTER TABLE `procurement_requisitions` ADD COLUMN `requested_item` varchar(300) NULL DEFAULT NULL AFTER `justification`'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='procurement_requisitions' AND COLUMN_NAME='attachments'),
    'SELECT 1',
    'ALTER TABLE `procurement_requisitions` ADD COLUMN `attachments` json NULL DEFAULT NULL AFTER `requested_item`'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='procurement_requisitions' AND COLUMN_NAME='budget_line'),
    'SELECT 1',
    'ALTER TABLE `procurement_requisitions` ADD COLUMN `budget_line` varchar(100) NULL DEFAULT NULL AFTER `budget_code`'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='procurement_requisitions' AND COLUMN_NAME='estimated_unit_cost'),
    'SELECT 1',
    'ALTER TABLE `procurement_requisitions` ADD COLUMN `estimated_unit_cost` decimal(12,2) NULL DEFAULT NULL AFTER `estimated_cost`'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='procurement_requisitions' AND COLUMN_NAME='quantity'),
    'SELECT 1',
    'ALTER TABLE `procurement_requisitions` ADD COLUMN `quantity` decimal(12,2) NULL DEFAULT NULL AFTER `estimated_unit_cost`'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='procurement_requisitions' AND COLUMN_NAME='delivery_location'),
    'SELECT 1',
    'ALTER TABLE `procurement_requisitions` ADD COLUMN `delivery_location` varchar(500) NULL DEFAULT NULL AFTER `delivery_required_by`'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='procurement_requisitions' AND COLUMN_NAME='audit_trail'),
    'SELECT 1',
    'ALTER TABLE `procurement_requisitions` ADD COLUMN `audit_trail` text NULL DEFAULT NULL AFTER `ceo_approved_at`'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -----------------------------------------------------------------------------
-- 23b. Procurement requisitions: multi-line items JSON
--     (2026_03_16_000001_add_line_items_to_procurement_requisitions)
-- -----------------------------------------------------------------------------
SET @db := DATABASE();
SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='procurement_requisitions' AND COLUMN_NAME='line_items'),
    'SELECT 1',
    'ALTER TABLE `procurement_requisitions` ADD COLUMN `line_items` json NULL DEFAULT NULL AFTER `requested_item`'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -----------------------------------------------------------------------------
-- 24. Suppliers registry extensions + created_at default
--     (2026_09_14_000004_extend_suppliers_table)
-- -----------------------------------------------------------------------------
SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='suppliers' AND COLUMN_NAME='supplier_category'),
    'SELECT 1',
    'ALTER TABLE `suppliers` ADD COLUMN `supplier_category` varchar(50) NULL DEFAULT NULL AFTER `is_active`'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='suppliers' AND COLUMN_NAME='sub_category'),
    'SELECT 1',
    'ALTER TABLE `suppliers` ADD COLUMN `sub_category` varchar(100) NULL DEFAULT NULL AFTER `supplier_category`'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='suppliers' AND COLUMN_NAME='risk_rating'),
    'SELECT 1',
    'ALTER TABLE `suppliers` ADD COLUMN `risk_rating` varchar(20) NOT NULL DEFAULT ''medium'''
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='suppliers' AND COLUMN_NAME='compliance_status'),
    'SELECT 1',
    'ALTER TABLE `suppliers` ADD COLUMN `compliance_status` varchar(50) NOT NULL DEFAULT ''pending'''
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='suppliers' AND COLUMN_NAME='performance_score'),
    'SELECT 1',
    'ALTER TABLE `suppliers` ADD COLUMN `performance_score` decimal(5,2) NOT NULL DEFAULT 50.00'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='suppliers' AND COLUMN_NAME='registration_number'),
    'SELECT 1',
    'ALTER TABLE `suppliers` ADD COLUMN `registration_number` varchar(100) NULL DEFAULT NULL AFTER `supplier_name`'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='suppliers' AND COLUMN_NAME='pin_certificate_path'),
    'SELECT 1',
    'ALTER TABLE `suppliers` ADD COLUMN `pin_certificate_path` varchar(500) NULL DEFAULT NULL AFTER `compliance_doc_path`'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='suppliers' AND COLUMN_NAME='cr12_path'),
    'SELECT 1',
    'ALTER TABLE `suppliers` ADD COLUMN `cr12_path` varchar(500) NULL DEFAULT NULL AFTER `pin_certificate_path`'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='suppliers' AND COLUMN_NAME='audited_financial_statements_path'),
    'SELECT 1',
    'ALTER TABLE `suppliers` ADD COLUMN `audited_financial_statements_path` varchar(500) NULL DEFAULT NULL AFTER `cr12_path`'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='suppliers' AND COLUMN_NAME='past_contracts'),
    'SELECT 1',
    'ALTER TABLE `suppliers` ADD COLUMN `past_contracts` json NULL DEFAULT NULL'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='suppliers' AND COLUMN_NAME='client_references'),
    'SELECT 1',
    'ALTER TABLE `suppliers` ADD COLUMN `client_references` json NULL DEFAULT NULL'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='suppliers' AND COLUMN_NAME='staff_count'),
    'SELECT 1',
    'ALTER TABLE `suppliers` ADD COLUMN `staff_count` int(11) NULL DEFAULT NULL'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='suppliers' AND COLUMN_NAME='certifications'),
    'SELECT 1',
    'ALTER TABLE `suppliers` ADD COLUMN `certifications` json NULL DEFAULT NULL'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='suppliers' AND COLUMN_NAME='blacklist_status'),
    'SELECT 1',
    'ALTER TABLE `suppliers` ADD COLUMN `blacklist_status` varchar(50) NOT NULL DEFAULT ''active'''
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='suppliers' AND COLUMN_NAME='blacklist_reason'),
    'SELECT 1',
    'ALTER TABLE `suppliers` ADD COLUMN `blacklist_reason` text NULL DEFAULT NULL'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='suppliers' AND COLUMN_NAME='blacklisted_at'),
    'SELECT 1',
    'ALTER TABLE `suppliers` ADD COLUMN `blacklisted_at` datetime NULL DEFAULT NULL'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='suppliers' AND COLUMN_NAME='blacklisted_by'),
    'SELECT 1',
    'ALTER TABLE `suppliers` ADD COLUMN `blacklisted_by` bigint(20) unsigned NULL DEFAULT NULL'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='suppliers' AND COLUMN_NAME='performance_last_updated_at'),
    'SELECT 1',
    'ALTER TABLE `suppliers` ADD COLUMN `performance_last_updated_at` datetime NULL DEFAULT NULL'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='suppliers' AND COLUMN_NAME='performance_updated_by'),
    'SELECT 1',
    'ALTER TABLE `suppliers` ADD COLUMN `performance_updated_by` bigint(20) unsigned NULL DEFAULT NULL'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='suppliers' AND COLUMN_NAME='notes'),
    'SELECT 1',
    'ALTER TABLE `suppliers` ADD COLUMN `notes` text NULL DEFAULT NULL'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- production.sql cannot change existing column defaults; align created_at.
SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='suppliers' AND COLUMN_NAME='created_at'),
    'ALTER TABLE `suppliers` MODIFY COLUMN `created_at` datetime NULL DEFAULT CURRENT_TIMESTAMP',
    'SELECT 1'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -----------------------------------------------------------------------------
-- 25. Assets: tagging, custodian, location, GRN / requisition links
--     (2026_09_15_000001_extend_assets_table)
-- -----------------------------------------------------------------------------
SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='assets' AND COLUMN_NAME='tag_number'),
    'SELECT 1',
    'ALTER TABLE `assets` ADD COLUMN `tag_number` varchar(50) NULL DEFAULT NULL AFTER `asset_number`'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='assets' AND INDEX_NAME='assets_tag_number_unique'),
    'SELECT 1',
    'ALTER TABLE `assets` ADD UNIQUE KEY `assets_tag_number_unique` (`tag_number`)'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='assets' AND COLUMN_NAME='qr_code_path'),
    'SELECT 1',
    'ALTER TABLE `assets` ADD COLUMN `qr_code_path` varchar(500) NULL DEFAULT NULL AFTER `tag_number`'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='assets' AND COLUMN_NAME='custodian_id'),
    'SELECT 1',
    'ALTER TABLE `assets` ADD COLUMN `custodian_id` bigint(20) unsigned NULL DEFAULT NULL AFTER `qr_code_path`'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='assets' AND COLUMN_NAME='location_name'),
    'SELECT 1',
    'ALTER TABLE `assets` ADD COLUMN `location_name` varchar(255) NULL DEFAULT NULL AFTER `custodian_id`'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='assets' AND COLUMN_NAME='building'),
    'SELECT 1',
    'ALTER TABLE `assets` ADD COLUMN `building` varchar(100) NULL DEFAULT NULL AFTER `location_name`'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='assets' AND COLUMN_NAME='room'),
    'SELECT 1',
    'ALTER TABLE `assets` ADD COLUMN `room` varchar(100) NULL DEFAULT NULL AFTER `building`'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='assets' AND COLUMN_NAME='asset_status'),
    'SELECT 1',
    'ALTER TABLE `assets` ADD COLUMN `asset_status` varchar(50) NOT NULL DEFAULT ''new'' AFTER `room`'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='assets' AND COLUMN_NAME='handover_date'),
    'SELECT 1',
    'ALTER TABLE `assets` ADD COLUMN `handover_date` date NULL DEFAULT NULL AFTER `asset_status`'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='assets' AND COLUMN_NAME='grn_id'),
    'SELECT 1',
    'ALTER TABLE `assets` ADD COLUMN `grn_id` bigint(20) unsigned NULL DEFAULT NULL AFTER `handover_date`'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
  SELECT IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='assets' AND COLUMN_NAME='procurement_requisition_id'),
    'SELECT 1',
    'ALTER TABLE `assets` ADD COLUMN `procurement_requisition_id` bigint(20) unsigned NULL DEFAULT NULL AFTER `grn_id`'
  )
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;





-- -----------------------------------------------------------------------------
-- 26. Financial Policy (upload in Finance; HOD sign-off gates department budgets)
--     Prefer deploy/production.sql (CREATE TABLE IF NOT EXISTS + ensure_* helpers).
--     Idempotent CREATE below for hosts that only re-run this patches file.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `finance_policies` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fiscal_year` varchar(20) NOT NULL,
  `title` varchar(300) NOT NULL,
  `version` varchar(50) DEFAULT NULL,
  `file_path` varchar(500) NOT NULL,
  `description` text DEFAULT NULL,
  `effective_date` date DEFAULT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'draft',
  `uploaded_by` bigint(20) unsigned DEFAULT NULL,
  `uploaded_at` datetime NOT NULL DEFAULT current_timestamp(),
  `published_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `finance_policies_uploaded_by_foreign` (`uploaded_by`),
  KEY `finance_policies_year_status_idx` (`fiscal_year`,`status`),
  CONSTRAINT `finance_policies_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `finance_policy_signoffs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `policy_id` bigint(20) unsigned NOT NULL,
  `policy_version` varchar(50) DEFAULT NULL,
  `signed_role` varchar(100) DEFAULT NULL,
  `department_id` bigint(20) unsigned NOT NULL,
  `staff_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `signed_name` varchar(200) NOT NULL,
  `employee_number` varchar(100) DEFAULT NULL,
  `signature` text DEFAULT NULL,
  `ip_address` varchar(64) DEFAULT NULL,
  `signed_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `finance_policy_signoffs_unique` (`policy_id`,`department_id`,`staff_id`),
  KEY `finance_policy_signoffs_department_id_foreign` (`department_id`),
  KEY `finance_policy_signoffs_staff_id_foreign` (`staff_id`),
  KEY `finance_policy_signoffs_user_id_foreign` (`user_id`),
  CONSTRAINT `finance_policy_signoffs_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`),
  CONSTRAINT `finance_policy_signoffs_policy_id_foreign` FOREIGN KEY (`policy_id`) REFERENCES `finance_policies` (`id`),
  CONSTRAINT `finance_policy_signoffs_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`),
  CONSTRAINT `finance_policy_signoffs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 27. Research activities (CMS body, schedule, documents vault)
-- -----------------------------------------------------------------------------
SET @db := DATABASE();

SET @sql := (SELECT IF(
  EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='research_projects' AND COLUMN_NAME='slug'),
  'SELECT 1',
  'ALTER TABLE `research_projects` ADD COLUMN `slug` varchar(320) NULL DEFAULT NULL AFTER `title`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='research_projects' AND COLUMN_NAME='body'),
  'SELECT 1',
  'ALTER TABLE `research_projects` ADD COLUMN `body` longtext NULL AFTER `abstract`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='research_projects' AND COLUMN_NAME='duration_value'),
  'SELECT 1',
  'ALTER TABLE `research_projects` ADD COLUMN `duration_value` int unsigned NULL DEFAULT NULL AFTER `start_date`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='research_projects' AND COLUMN_NAME='duration_unit'),
  'SELECT 1',
  'ALTER TABLE `research_projects` ADD COLUMN `duration_unit` varchar(20) NULL DEFAULT NULL AFTER `duration_value`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='research_projects' AND COLUMN_NAME='status_locked'),
  'SELECT 1',
  'ALTER TABLE `research_projects` ADD COLUMN `status_locked` tinyint(1) NOT NULL DEFAULT 0 AFTER `status`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='research_projects' AND COLUMN_NAME='visibility'),
  'SELECT 1',
  'ALTER TABLE `research_projects` ADD COLUMN `visibility` varchar(30) NOT NULL DEFAULT \'draft\' AFTER `is_featured`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='research_projects' AND COLUMN_NAME='published_at'),
  'SELECT 1',
  'ALTER TABLE `research_projects` ADD COLUMN `published_at` datetime NULL DEFAULT NULL AFTER `visibility`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (SELECT IF(
  EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='research_projects' AND INDEX_NAME='research_projects_slug_unique'),
  'SELECT 1',
  'ALTER TABLE `research_projects` ADD UNIQUE KEY `research_projects_slug_unique` (`slug`)'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `research_project_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `research_project_id` bigint(20) unsigned NOT NULL,
  `title` varchar(300) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `original_filename` varchar(300) DEFAULT NULL,
  `mime_type` varchar(120) DEFAULT NULL,
  `file_size` bigint(20) unsigned DEFAULT NULL,
  `sort_order` int unsigned NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `created_by` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `rpd_project_sort_idx` (`research_project_id`,`sort_order`),
  KEY `rpd_created_by_fk` (`created_by`),
  CONSTRAINT `rpd_project_fk` FOREIGN KEY (`research_project_id`) REFERENCES `research_projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `rpd_created_by_fk` FOREIGN KEY (`created_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 28. Research partnership inquiries (extended public partner form)
-- -----------------------------------------------------------------------------
SET @db := DATABASE();

SET @sql := (SELECT IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='partnership_requests' AND COLUMN_NAME='applicant_type'),'SELECT 1','ALTER TABLE `partnership_requests` ADD COLUMN `applicant_type` varchar(30) NOT NULL DEFAULT \'organisation\' AFTER `request_number`'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql := (SELECT IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='partnership_requests' AND COLUMN_NAME='first_name'),'SELECT 1','ALTER TABLE `partnership_requests` ADD COLUMN `first_name` varchar(120) NULL AFTER `applicant_type`'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql := (SELECT IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='partnership_requests' AND COLUMN_NAME='last_name'),'SELECT 1','ALTER TABLE `partnership_requests` ADD COLUMN `last_name` varchar(120) NULL AFTER `first_name`'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql := (SELECT IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='partnership_requests' AND COLUMN_NAME='alternative_email'),'SELECT 1','ALTER TABLE `partnership_requests` ADD COLUMN `alternative_email` varchar(255) NULL AFTER `email`'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql := (SELECT IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='partnership_requests' AND COLUMN_NAME='alternative_phone'),'SELECT 1','ALTER TABLE `partnership_requests` ADD COLUMN `alternative_phone` varchar(30) NULL AFTER `phone`'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql := (SELECT IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='partnership_requests' AND COLUMN_NAME='research_area'),'SELECT 1','ALTER TABLE `partnership_requests` ADD COLUMN `research_area` varchar(200) NULL AFTER `alternative_phone`'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql := (SELECT IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='partnership_requests' AND COLUMN_NAME='what_they_do'),'SELECT 1','ALTER TABLE `partnership_requests` ADD COLUMN `what_they_do` text NULL AFTER `research_area`'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql := (SELECT IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='partnership_requests' AND COLUMN_NAME='why_partnership'),'SELECT 1','ALTER TABLE `partnership_requests` ADD COLUMN `why_partnership` text NULL AFTER `what_they_do`'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql := (SELECT IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='partnership_requests' AND COLUMN_NAME='organisation_details'),'SELECT 1','ALTER TABLE `partnership_requests` ADD COLUMN `organisation_details` text NULL AFTER `organization_name`'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql := (SELECT IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='partnership_requests' AND COLUMN_NAME='individual_details'),'SELECT 1','ALTER TABLE `partnership_requests` ADD COLUMN `individual_details` text NULL AFTER `organisation_details`'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `partnership_request_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `partnership_request_id` bigint(20) unsigned NOT NULL,
  `title` varchar(300) DEFAULT NULL,
  `file_path` varchar(500) NOT NULL,
  `original_filename` varchar(300) DEFAULT NULL,
  `mime_type` varchar(120) DEFAULT NULL,
  `file_size` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `prd_request_fk` (`partnership_request_id`),
  CONSTRAINT `prd_request_fk` FOREIGN KEY (`partnership_request_id`) REFERENCES `partnership_requests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 29. Technical plan outputs â€” quarter segmentation (independent module plans)
-- -----------------------------------------------------------------------------
SET @db := DATABASE();

SET @sql := (SELECT IF(
  EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='me_plan_outputs' AND COLUMN_NAME='quarter'),
  'SELECT 1',
  'ALTER TABLE `me_plan_outputs` ADD COLUMN `quarter` tinyint(3) unsigned NULL DEFAULT NULL AFTER `planned_unit`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -----------------------------------------------------------------------------
-- 30. Staff weekly time logs (digitized STAFF WEEKLY TIME LOG form)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `staff_weekly_time_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `log_code` varchar(40) NOT NULL,
  `staff_id` bigint(20) unsigned NOT NULL,
  `log_year` smallint(5) unsigned NOT NULL,
  `log_month` tinyint(3) unsigned NOT NULL,
  `week_number` tinyint(3) unsigned NOT NULL,
  `week_ref` varchar(30) NOT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'draft',
  `total_hours` decimal(8,2) NOT NULL DEFAULT 0.00,
  `total_units` decimal(10,2) DEFAULT NULL,
  `employee_signed_name` varchar(200) DEFAULT NULL,
  `employee_signed_at` timestamp NULL DEFAULT NULL,
  `manager_staff_id` bigint(20) unsigned DEFAULT NULL,
  `manager_signed_name` varchar(200) DEFAULT NULL,
  `manager_signature` varchar(300) DEFAULT NULL,
  `manager_signed_at` timestamp NULL DEFAULT NULL,
  `manager_self_endorsed` tinyint(1) NOT NULL DEFAULT 0,
  `hr_reviewed_by_staff_id` bigint(20) unsigned DEFAULT NULL,
  `hr_reviewed_at` timestamp NULL DEFAULT NULL,
  `hr_notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `staff_weekly_time_logs_log_code_unique` (`log_code`),
  UNIQUE KEY `swtl_staff_week_unique` (`staff_id`,`log_year`,`log_month`,`week_number`),
  KEY `swtl_status_submitted_idx` (`status`,`employee_signed_at`),
  KEY `swtl_period_idx` (`log_year`,`log_month`,`week_number`),
  KEY `swtl_manager_staff_fk` (`manager_staff_id`),
  KEY `swtl_hr_reviewer_fk` (`hr_reviewed_by_staff_id`),
  CONSTRAINT `staff_weekly_time_logs_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE,
  CONSTRAINT `staff_weekly_time_logs_manager_staff_id_foreign` FOREIGN KEY (`manager_staff_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `staff_weekly_time_logs_hr_reviewed_by_staff_id_foreign` FOREIGN KEY (`hr_reviewed_by_staff_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `staff_weekly_time_log_days` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `weekly_time_log_id` bigint(20) unsigned NOT NULL,
  `work_date` date NOT NULL,
  `day_label` varchar(10) NOT NULL,
  `in_month` tinyint(1) NOT NULL DEFAULT 1,
  `time_in` time DEFAULT NULL,
  `time_out` time DEFAULT NULL,
  `tasks_accomplished` text DEFAULT NULL,
  `initials` varchar(20) DEFAULT NULL,
  `department_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`department_ids`)),
  `approval_sign` varchar(120) DEFAULT NULL,
  `total_hours` decimal(6,2) DEFAULT NULL,
  `total_units` decimal(8,2) DEFAULT NULL,
  `display_order` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `swtld_log_date_unique` (`weekly_time_log_id`,`work_date`),
  CONSTRAINT `swtld_log_fk` FOREIGN KEY (`weekly_time_log_id`) REFERENCES `staff_weekly_time_logs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;




-- -----------------------------------------------------------------------------
-- 31. IQA assessments (NATIONAL POLYTECHNIC QUALITY AUDIT TOOL)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `iqa_assessments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL DEFAULT 'NATIONAL POLYTECHNIC QUALITY AUDIT TOOL',
  `assessment_year` smallint(5) unsigned DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `current_section` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`payload`)),
  `created_by_user_id` bigint(20) unsigned DEFAULT NULL,
  `updated_by_user_id` bigint(20) unsigned DEFAULT NULL,
  `published_by_user_id` bigint(20) unsigned DEFAULT NULL,
  `publisher_name` varchar(200) DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `iqa_status_year_idx` (`status`,`assessment_year`),
  KEY `iqa_assessments_created_by_user_id_foreign` (`created_by_user_id`),
  KEY `iqa_assessments_updated_by_user_id_foreign` (`updated_by_user_id`),
  KEY `iqa_assessments_published_by_user_id_foreign` (`published_by_user_id`),
  CONSTRAINT `iqa_assessments_created_by_user_id_foreign` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `iqa_assessments_updated_by_user_id_foreign` FOREIGN KEY (`updated_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `iqa_assessments_published_by_user_id_foreign` FOREIGN KEY (`published_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 32. Retire QCA flags and QA corrective actions
DROP TABLE IF EXISTS `qca_milestones`;
DROP TABLE IF EXISTS `qca_flags`;
DROP TABLE IF EXISTS `qa_corrective_actions`;

-- -----------------------------------------------------------------------------
-- 33. Academic workplans + lesson plan QA acknowledgement columns
-- -----------------------------------------------------------------------------
ALTER TABLE `lesson_plans`
    ADD COLUMN IF NOT EXISTS `qa_acknowledged_by` bigint(20) unsigned NULL DEFAULT NULL AFTER `registrar_visible`,
    ADD COLUMN IF NOT EXISTS `qa_acknowledged_at` datetime NULL DEFAULT NULL AFTER `qa_acknowledged_by`,
    ADD COLUMN IF NOT EXISTS `qa_comments` text NULL DEFAULT NULL AFTER `qa_acknowledged_at`;

CREATE TABLE IF NOT EXISTS `academic_workplans` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `workplan_number` varchar(40) NOT NULL,
  `department_id` bigint(20) unsigned NOT NULL,
  `semester_id` bigint(20) unsigned NOT NULL,
  `title` varchar(300) NOT NULL,
  `objectives` text DEFAULT NULL,
  `resources` text DEFAULT NULL,
  `kpis` text DEFAULT NULL,
  `status` varchar(40) NOT NULL DEFAULT 'draft',
  `prepared_by_staff_id` bigint(20) unsigned NOT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `registrar_status` varchar(40) NOT NULL DEFAULT 'pending',
  `registrar_staff_id` bigint(20) unsigned DEFAULT NULL,
  `registrar_acted_at` timestamp NULL DEFAULT NULL,
  `registrar_comments` text DEFAULT NULL,
  `qa_status` varchar(40) NOT NULL DEFAULT 'pending',
  `qa_staff_id` bigint(20) unsigned DEFAULT NULL,
  `qa_acted_at` timestamp NULL DEFAULT NULL,
  `qa_comments` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `academic_workplans_workplan_number_unique` (`workplan_number`),
  KEY `awp_dept_sem_status_idx` (`department_id`,`semester_id`,`status`),
  KEY `academic_workplans_semester_id_foreign` (`semester_id`),
  KEY `academic_workplans_prepared_by_staff_id_foreign` (`prepared_by_staff_id`),
  KEY `academic_workplans_registrar_staff_id_foreign` (`registrar_staff_id`),
  KEY `academic_workplans_qa_staff_id_foreign` (`qa_staff_id`),
  CONSTRAINT `academic_workplans_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `academic_workplans_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`),
  CONSTRAINT `academic_workplans_prepared_by_staff_id_foreign` FOREIGN KEY (`prepared_by_staff_id`) REFERENCES `staff` (`id`),
  CONSTRAINT `academic_workplans_registrar_staff_id_foreign` FOREIGN KEY (`registrar_staff_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `academic_workplans_qa_staff_id_foreign` FOREIGN KEY (`qa_staff_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `academic_workplan_activities` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `workplan_id` bigint(20) unsigned NOT NULL,
  `activity` varchar(500) NOT NULL,
  `timeline_start` date DEFAULT NULL,
  `timeline_end` date DEFAULT NULL,
  `kpi` varchar(500) DEFAULT NULL,
  `resources` varchar(500) DEFAULT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `academic_workplan_activities_workplan_id_foreign` (`workplan_id`),
  CONSTRAINT `academic_workplan_activities_workplan_id_foreign` FOREIGN KEY (`workplan_id`) REFERENCES `academic_workplans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 34. Staff archive + soft delete (HR archive)
-- -----------------------------------------------------------------------------
ALTER TABLE `staff`
    ADD COLUMN IF NOT EXISTS `archived_at` timestamp NULL DEFAULT NULL AFTER `exit_date`,
    ADD COLUMN IF NOT EXISTS `archived_by` bigint(20) unsigned NULL DEFAULT NULL AFTER `archived_at`,
    ADD COLUMN IF NOT EXISTS `archive_reason` text NULL DEFAULT NULL AFTER `archived_by`,
    ADD COLUMN IF NOT EXISTS `deleted_at` timestamp NULL DEFAULT NULL AFTER `updated_at`;

-- -----------------------------------------------------------------------------
-- 35. Leave catalog overhaul (coverages, sick half-pay, carry-forward LM+HR)
-- -----------------------------------------------------------------------------
-- Prefer: php artisan migrate  (2026_09_23_140000_hardcode_leave_catalog_and_coverages)
-- Catalog source of truth: web/config/tich-leave.php (LeaveCatalogService::ensureSynced).

ALTER TABLE `leave_requests`
    ADD COLUMN IF NOT EXISTS `family_relation` varchar(30) NULL DEFAULT NULL AFTER `reason`,
    ADD COLUMN IF NOT EXISTS `supporting_document_path` varchar(500) NULL DEFAULT NULL AFTER `medical_certificate_path`,
    ADD COLUMN IF NOT EXISTS `supporting_document_name` varchar(255) NULL DEFAULT NULL AFTER `supporting_document_path`,
    ADD COLUMN IF NOT EXISTS `sick_full_pay_days` smallint(5) unsigned NULL DEFAULT NULL AFTER `days_requested`,
    ADD COLUMN IF NOT EXISTS `sick_half_pay_days` smallint(5) unsigned NULL DEFAULT NULL AFTER `sick_full_pay_days`;

CREATE TABLE IF NOT EXISTS `leave_request_coverages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `leave_request_id` bigint(20) unsigned NOT NULL,
  `department_id` bigint(20) unsigned NOT NULL,
  `cover_staff_id` bigint(20) unsigned NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'accepted',
  `notified_at` timestamp NULL DEFAULT NULL,
  `access_granted_at` timestamp NULL DEFAULT NULL,
  `access_revoked_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `leave_cov_req_dept_unique` (`leave_request_id`,`department_id`),
  KEY `leave_request_coverages_department_id_foreign` (`department_id`),
  KEY `leave_request_coverages_cover_staff_id_foreign` (`cover_staff_id`),
  CONSTRAINT `leave_request_coverages_leave_request_id_foreign` FOREIGN KEY (`leave_request_id`) REFERENCES `leave_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `leave_request_coverages_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `leave_request_coverages_cover_staff_id_foreign` FOREIGN KEY (`cover_staff_id`) REFERENCES `staff` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `leave_coverage_access_grants` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `leave_request_coverage_id` bigint(20) unsigned NOT NULL,
  `cover_user_id` bigint(20) unsigned NOT NULL,
  `role_id` bigint(20) unsigned NOT NULL,
  `department_id` bigint(20) unsigned NOT NULL,
  `campus_id` bigint(20) unsigned NULL DEFAULT NULL,
  `was_preexisting` tinyint(1) NOT NULL DEFAULT 0,
  `granted_at` timestamp NULL DEFAULT NULL,
  `revoked_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `leave_cov_grant_cov_fk` (`leave_request_coverage_id`),
  KEY `leave_coverage_access_grants_cover_user_id_foreign` (`cover_user_id`),
  KEY `leave_coverage_access_grants_role_id_foreign` (`role_id`),
  KEY `leave_coverage_access_grants_department_id_foreign` (`department_id`),
  CONSTRAINT `leave_cov_grant_cov_fk` FOREIGN KEY (`leave_request_coverage_id`) REFERENCES `leave_request_coverages` (`id`) ON DELETE CASCADE,
  CONSTRAINT `leave_coverage_access_grants_cover_user_id_foreign` FOREIGN KEY (`cover_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `leave_coverage_access_grants_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `leave_coverage_access_grants_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `leave_sick_pay_adjustments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `leave_request_id` bigint(20) unsigned NOT NULL,
  `staff_id` bigint(20) unsigned NOT NULL,
  `year` smallint(5) unsigned NOT NULL,
  `month` tinyint(3) unsigned NOT NULL,
  `half_pay_days` smallint(5) unsigned NOT NULL,
  `daily_rate` decimal(12,2) NULL DEFAULT NULL,
  `deduction_amount` decimal(12,2) NULL DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `applied_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `leave_sick_pay_unique` (`leave_request_id`,`year`,`month`),
  KEY `leave_sick_pay_adjustments_staff_id_foreign` (`staff_id`),
  CONSTRAINT `leave_sick_pay_adjustments_leave_request_id_foreign` FOREIGN KEY (`leave_request_id`) REFERENCES `leave_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `leave_sick_pay_adjustments_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `leave_carry_forward_requests`
    ADD COLUMN IF NOT EXISTS `line_manager_status` varchar(30) NOT NULL DEFAULT 'pending' AFTER `status`,
    ADD COLUMN IF NOT EXISTS `line_manager_staff_id` bigint(20) unsigned NULL DEFAULT NULL AFTER `line_manager_status`,
    ADD COLUMN IF NOT EXISTS `line_manager_acted_at` timestamp NULL DEFAULT NULL AFTER `line_manager_staff_id`,
    ADD COLUMN IF NOT EXISTS `line_manager_notes` text NULL DEFAULT NULL AFTER `line_manager_acted_at`,
    ADD COLUMN IF NOT EXISTS `hr_status` varchar(30) NOT NULL DEFAULT 'pending' AFTER `line_manager_notes`;

UPDATE `leave_types` SET `days_allowed_per_year`=5, `calculation_type`='working_days', `is_active`=1, `requires_certificate`=0, `requires_hod_approval`=0, `requires_hr_approval`=1, `description`='5 working days when mother, father, child, or spouse is sick.' WHERE `leave_code`='COMP';
UPDATE `leave_types` SET `days_allowed_per_year`=14, `calculation_type`='working_days', `requires_medical_certificate`=1, `requires_certificate`=1, `requires_hod_approval`=0, `requires_hr_approval`=1, `description`='14 working days: first 7 full pay, next 7 half pay.' WHERE `leave_code`='SICK';
UPDATE `leave_types` SET `days_allowed_per_year`=30, `calculation_type`='calendar_days', `requires_certificate`=1, `requires_hod_approval`=0, `requires_hr_approval`=1, `description`='30 calendar days (includes weekends and public holidays).' WHERE `leave_code`='ADOPT';
INSERT INTO `leave_types` (`leave_code`, `leave_name`, `days_allowed_per_year`, `accrual_type`, `calculation_type`, `is_paid`, `requires_medical_certificate`, `requires_certificate`, `requires_hod_approval`, `requires_hr_approval`, `gender_restriction`, `min_service_months`, `carry_forward_days`, `notice_period_days`, `is_active`, `description`)
SELECT 'BEREAVEMENT', 'Bereavement Leave', 5, 'none', 'working_days', 1, 0, 0, 0, 1, 'any', 0, 0, 0, 1, '5 working days when mother, father, child, or spouse passes away.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `leave_types` WHERE `leave_code`='BEREAVEMENT');
INSERT INTO `leave_types` (`leave_code`, `leave_name`, `days_allowed_per_year`, `accrual_type`, `calculation_type`, `is_paid`, `requires_medical_certificate`, `requires_certificate`, `requires_hod_approval`, `requires_hr_approval`, `gender_restriction`, `min_service_months`, `carry_forward_days`, `notice_period_days`, `is_active`, `description`)
SELECT 'COMPOFF', 'Compensatory Leave', 0, 'none', 'working_days', 1, 0, 0, 0, 1, 'any', 0, 0, 0, 0, 'Unavailable â€” on hold.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `leave_types` WHERE `leave_code`='COMPOFF');
UPDATE `leave_types` SET `is_active`=0 WHERE `leave_code`='COMPOFF';

-- -----------------------------------------------------------------------------
-- 36. Leave application form contact fields (paper sheet parity)
-- -----------------------------------------------------------------------------
ALTER TABLE `leave_requests`
    ADD COLUMN IF NOT EXISTS `contact_mobile` varchar(40) NULL DEFAULT NULL AFTER `handover_notes`,
    ADD COLUMN IF NOT EXISTS `contact_email` varchar(191) NULL DEFAULT NULL AFTER `contact_mobile`,
    ADD COLUMN IF NOT EXISTS `contact_postal_address` varchar(255) NULL DEFAULT NULL AFTER `contact_email`;


-- -----------------------------------------------------------------------------
-- 37. Marketing roles (CMO / Marketing Officer) + Marketing department modules
--     Roles are also materialized by RbacCatalogService on boot when app code is
--     deployed; this patch covers hosts that only apply SQL and/or never ran the
--     2026_09_22 marketing department_modules migrations.
-- -----------------------------------------------------------------------------
INSERT INTO `roles` (`role_name`, `display_name`, `role_category`, `module_key`, `description`, `is_system_role`, `created_at`)
SELECT 'Chief Marketing Officer', 'Chief Marketing Officer', 'administrative', 'marketing',
       'Marketing leadership - website content, branding, and site settings.', 1, NOW()
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `roles` WHERE `role_name` = 'Chief Marketing Officer');

INSERT INTO `roles` (`role_name`, `display_name`, `role_category`, `module_key`, `description`, `is_system_role`, `created_at`)
SELECT 'Marketing Officer', 'Marketing Officer', 'administrative', 'marketing',
       'Marketing operations - website content, branding, and site settings.', 1, NOW()
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `roles` WHERE `role_name` = 'Marketing Officer');

UPDATE `roles`
SET `display_name` = 'Chief Marketing Officer',
    `role_category` = 'administrative',
    `module_key` = 'marketing',
    `description` = 'Marketing leadership - website content, branding, and site settings.',
    `is_system_role` = 1
WHERE `role_name` = 'Chief Marketing Officer';

UPDATE `roles`
SET `display_name` = 'Marketing Officer',
    `role_category` = 'administrative',
    `module_key` = 'marketing',
    `description` = 'Marketing operations - website content, branding, and site settings.',
    `is_system_role` = 1
WHERE `role_name` = 'Marketing Officer';

INSERT INTO `department_modules` (`department_id`, `module_key`, `assigned_at`, `assigned_by`)
SELECT d.`id`, m.`module_key`, NOW(), NULL
FROM `departments` d
CROSS JOIN (
    SELECT 'portal' AS `module_key`
    UNION ALL SELECT 'site_settings'
) m
WHERE d.`is_active` = 1
  AND (
      d.`dept_code` = 'MKT'
      OR d.`dept_code` LIKE 'MKT%'
      OR d.`dept_name` LIKE '%Marketing%'
  )
  AND NOT EXISTS (
      SELECT 1 FROM `department_modules` dm
      WHERE dm.`department_id` = d.`id` AND dm.`module_key` = m.`module_key`
  );
-- -----------------------------------------------------------------------------
-- 38. Remove campuses.campus_code (2026_09_23_000006)
--     production.sql CREATE TABLE no longer includes the column; this drops it
--     on hosts that still have it from earlier schema.
-- -----------------------------------------------------------------------------
ALTER TABLE `campuses` DROP INDEX IF EXISTS `campuses_campus_code_unique`;
ALTER TABLE `campuses` DROP COLUMN IF EXISTS `campus_code`;



-- -----------------------------------------------------------------------------
-- 39. staff.preferred_erp_email â€” personal vs organisational/secondary for ERP mail
-- -----------------------------------------------------------------------------
CALL `tich_ensure_column`('staff', 'preferred_erp_email', 'varchar(20) NOT NULL DEFAULT \'primary\'');






-- -----------------------------------------------------------------------------
-- 40. Financial aid, sponsorship inquiries, student year, donation pledge fields
--     (2026_09_29_000002 â€¦ 2026_09_29_000005)
--     Note: `donations` already exists (campaign ledger). Public pledge fields are
--     added onto that table; sponsorship_inquiries is new.
-- -----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `financial_aid_opportunities` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(300) NOT NULL,
  `slug` varchar(300) NOT NULL,
  `description` text NOT NULL,
  `eligibility_criteria` text NULL,
  `application_process` text NULL,
  `amount` decimal(12,2) NULL,
  `funding_type` enum('scholarship','grant','loan','work_study') NOT NULL DEFAULT 'scholarship',
  `application_open_date` date NULL,
  `application_deadline` date NULL,
  `status` enum('draft','published','closed','archived') NOT NULL DEFAULT 'draft',
  `published_at` datetime NULL,
  `created_by` bigint unsigned NULL,
  `updated_by` bigint unsigned NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fa_opportunities_slug_unique` (`slug`),
  KEY `fa_opportunities_status_published_idx` (`status`,`published_at`),
  KEY `fa_opportunities_deadline_idx` (`application_deadline`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `financial_aid_applications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `financial_aid_opportunity_id` bigint unsigned NOT NULL,
  `student_id` bigint unsigned NULL,
  `student_name` varchar(300) NOT NULL,
  `student_email` varchar(255) NOT NULL,
  `student_phone` varchar(30) NULL,
  `student_number` varchar(50) NULL,
  `program_applied` varchar(300) NULL,
  `personal_statement` text NULL,
  `financial_need_statement` text NULL,
  `supporting_documents` json NULL,
  `status` enum('pending','under_review','approved','rejected','allocated') NOT NULL DEFAULT 'pending',
  `admin_notes` text NULL,
  `reviewed_by` bigint unsigned NULL,
  `reviewed_at` datetime NULL,
  `approved_at` datetime NULL,
  `approved_amount` decimal(12,2) NULL,
  `allocation_status` enum('pending','allocated','partial') NOT NULL DEFAULT 'pending',
  `allocated_by` bigint unsigned NULL,
  `allocated_at` datetime NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fa_apps_opportunity_status_idx` (`financial_aid_opportunity_id`,`status`),
  KEY `fa_apps_student_idx` (`student_id`),
  KEY `fa_apps_reviewed_by_idx` (`reviewed_by`),
  KEY `fa_apps_allocated_by_idx` (`allocated_by`),
  CONSTRAINT `fa_apps_opportunity_fk` FOREIGN KEY (`financial_aid_opportunity_id`) REFERENCES `financial_aid_opportunities` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fa_apps_student_fk` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fa_apps_reviewed_by_fk` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fa_apps_allocated_by_fk` FOREIGN KEY (`allocated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CALL `tich_ensure_column`('financial_aid_applications', 'approved_at', 'datetime NULL');

CALL `tich_ensure_column`('students', 'current_year', 'tinyint NULL COMMENT \'Current academic year: 1, 2, 3, 4\'');

CREATE TABLE IF NOT EXISTS `sponsorship_inquiries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `sponsor_type` enum('full','partial','co_sponsor','named_scholarship') NOT NULL,
  `duration` enum('1','2','3','ongoing') NOT NULL,
  `preferred_field` varchar(50) NULL,
  `sponsor_name` varchar(300) NOT NULL,
  `sponsor_email` varchar(255) NOT NULL,
  `sponsor_phone` varchar(30) NOT NULL,
  `sponsor_message` text NULL,
  `status` enum('pending','contacted','in_progress','completed','declined') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sponsorship_inquiries_status_created_idx` (`status`,`created_at`),
  KEY `sponsorship_inquiries_email_idx` (`sponsor_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Public donation pledge fields on existing campaign `donations` table
CALL `tich_ensure_column`('donations', 'donation_type', 'varchar(30) NULL');
CALL `tich_ensure_column`('donations', 'designation', 'varchar(50) NULL');
CALL `tich_ensure_column`('donations', 'message', 'text NULL');
CALL `tich_ensure_column`('donations', 'status', 'varchar(30) NOT NULL DEFAULT \'pending\'');
CALL `tich_ensure_column`('donations', 'updated_at', 'timestamp NULL');

-- Allow pledge rows before payment details are complete (additive ALTER for existing hosts)
ALTER TABLE `donations` MODIFY COLUMN `payment_method` varchar(50) NULL;
ALTER TABLE `donations` MODIFY COLUMN `donation_date` date NULL;
ALTER TABLE `donations` MODIFY COLUMN `amount_KES` decimal(14,2) NULL;
-- PRESENT IN PRODUCTION UP TO HERE (snapshot: deploy/tichafri_dbmain.sql)

-- -----------------------------------------------------------------------------
-- 41. Student schema gaps vs local (compared to tichafri_dbmain.sql, 2026-09-30)
-- Missing tables used by Academics / Administration existing-student flows.
-- -----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `academic_records` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint(20) unsigned NOT NULL,
  `program_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned DEFAULT NULL,
  `semester_id` bigint(20) unsigned DEFAULT NULL,
  `enrollment_date` date NOT NULL,
  `completion_date` date DEFAULT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'active',
  `gpa` decimal(4,2) DEFAULT NULL,
  `units_registered` int(11) NOT NULL DEFAULT 0,
  `units_completed` int(11) NOT NULL DEFAULT 0,
  `entry_pathway` varchar(100) DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `academic_records_academic_year_id_foreign` (`academic_year_id`),
  KEY `academic_records_semester_id_foreign` (`semester_id`),
  KEY `academic_records_created_by_foreign` (`created_by`),
  KEY `academic_records_student_id_status_index` (`student_id`,`status`),
  KEY `academic_records_program_id_status_index` (`program_id`,`status`),
  CONSTRAINT `academic_records_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE SET NULL,
  CONSTRAINT `academic_records_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `academic_records_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `academic_programs` (`id`),
  CONSTRAINT `academic_records_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE SET NULL,
  CONSTRAINT `academic_records_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `student_financial_records` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned DEFAULT NULL,
  `semester_id` bigint(20) unsigned DEFAULT NULL,
  `total_chargeable` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_paid` decimal(12,2) NOT NULL DEFAULT 0.00,
  `outstanding_balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payment_method` varchar(50) DEFAULT NULL,
  `payment_reference` varchar(100) DEFAULT NULL,
  `payment_date` date DEFAULT NULL,
  `recorded_by` bigint(20) unsigned DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `student_financial_records_academic_year_id_foreign` (`academic_year_id`),
  KEY `student_financial_records_semester_id_foreign` (`semester_id`),
  KEY `student_financial_records_recorded_by_foreign` (`recorded_by`),
  KEY `student_financial_records_student_id_payment_date_index` (`student_id`,`payment_date`),
  CONSTRAINT `student_financial_records_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_financial_records_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_financial_records_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_financial_records_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Align student name nullability with local (rejects nameless student rows)
UPDATE `students` SET `first_name` = COALESCE(NULLIF(TRIM(`first_name`), ''), 'Unknown') WHERE `first_name` IS NULL OR TRIM(`first_name`) = '';
UPDATE `students` SET `surname` = COALESCE(NULLIF(TRIM(`surname`), ''), 'Unknown') WHERE `surname` IS NULL OR TRIM(`surname`) = '';
ALTER TABLE `students`
    MODIFY COLUMN `first_name` varchar(100) NOT NULL,
    MODIFY COLUMN `surname` varchar(100) NOT NULL;

-- -----------------------------------------------------------------------------
-- 42. Remaining missing tables vs local (excl. academic_records / student_financial_records from Â§41)
-- Assets, procurement/RFQ, marketing, QA training, stock. Safe: CREATE IF NOT EXISTS.
-- Full copy also in deploy/missing-tables-prod-patch.sql â€” run that file on production.
-- -----------------------------------------------------------------------------
-- See deploy/missing-tables-prod-patch.sql for the 25 CREATE TABLE statements.
-- (Kept in a dedicated file so production-patches.sql stays smaller; apply that SQL next.)

-- PRESENT IN PRODUCTION UP TO HERE (after applying Â§42)

-- -----------------------------------------------------------------------------
-- 43. Staff job description (rich text, visible read-only on employee dashboard)
-- -----------------------------------------------------------------------------
ALTER TABLE `staff`
    ADD COLUMN IF NOT EXISTS `job_description` longtext NULL DEFAULT NULL AFTER `job_title`;

-- PRESENT IN PRODUCTION UP TO HERE (after applying Â§43)

-- -----------------------------------------------------------------------------
-- 44. Chart of Accounts: `account_category` replaced by `currency`
--     (2026_09_30_000001_replace_account_category_with_currency_in_chart_of_accounts)
--     Live dump `tichafri_dbmain.sql` still has NOT NULL `account_category` and
--     NO `currency`. Excel import writes `currency` only â†’ prod inserts fail
--     until this section runs. production.sql is add-only, so the DROP lives here.
-- -----------------------------------------------------------------------------
SET @db := DATABASE();
SET @sql := (SELECT IF(
  EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='chart_of_accounts' AND COLUMN_NAME='currency'),
  'SELECT 1',
  'ALTER TABLE `chart_of_accounts` ADD COLUMN `currency` varchar(10) NOT NULL DEFAULT ''KES'' AFTER `account_type`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE `chart_of_accounts` SET `currency` = 'KES' WHERE `currency` IS NULL OR `currency` = '';

SET @sql := (SELECT IF(
  EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='chart_of_accounts' AND COLUMN_NAME='account_category'),
  'ALTER TABLE `chart_of_accounts` DROP COLUMN `account_category`',
  'SELECT 1'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
-- APPLY ON PRODUCTION: required for chart-of-accounts Excel import (see tichafri_dbmain.sql)

-- -----------------------------------------------------------------------------
-- 45. Work from home requests (independent of leave)
--     (2026_10_01_180000_create_work_from_home_requests_table)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `work_from_home_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `request_code` varchar(40) NOT NULL,
  `staff_id` bigint unsigned NOT NULL,
  `supervisor_staff_id` bigint unsigned DEFAULT NULL,
  `supervisor_name` varchar(200) DEFAULT NULL,
  `department_name` varchar(200) DEFAULT NULL,
  `job_title` varchar(200) DEFAULT NULL,
  `arrangement_type` varchar(40) NOT NULL DEFAULT 'work_from_home',
  `work_date` date NOT NULL,
  `work_year` smallint unsigned NOT NULL,
  `work_month` tinyint unsigned NOT NULL,
  `week_of_month` tinyint unsigned NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `total_hours` decimal(5,2) DEFAULT NULL,
  `period_start` date DEFAULT NULL,
  `period_end` date DEFAULT NULL,
  `remote_tasks` json DEFAULT NULL,
  `considerations` json DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'pending_hr',
  `submitted_at` timestamp NULL DEFAULT NULL,
  `hr_reviewed_by_staff_id` bigint unsigned DEFAULT NULL,
  `hr_reviewed_at` timestamp NULL DEFAULT NULL,
  `hr_notes` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `work_from_home_requests_request_code_unique` (`request_code`),
  UNIQUE KEY `wfh_staff_date_unique` (`staff_id`,`work_date`),
  KEY `wfh_staff_month_idx` (`staff_id`,`work_year`,`work_month`),
  KEY `wfh_status_submitted_idx` (`status`,`submitted_at`),
  KEY `work_from_home_requests_supervisor_staff_id_foreign` (`supervisor_staff_id`),
  KEY `work_from_home_requests_hr_reviewed_by_staff_id_foreign` (`hr_reviewed_by_staff_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- APPLY ON PRODUCTION: employee portal WFH apply + HR review menu

-- -----------------------------------------------------------------------------
-- 46. Chart of Accounts: parent/child index for the account tree
--     The chart is drawn as a tree (children under their parent account) and
--     parent balances are rolled up from their descendants, both of which look up
--     children by parent code. Production may predate the index, so add it only
--     when it is missing.
-- -----------------------------------------------------------------------------
SET @db := DATABASE();
SET @sql := (SELECT IF(
  EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='chart_of_accounts' AND INDEX_NAME='chart_of_accounts_parent_account_code_index'),
  'SELECT 1',
  'ALTER TABLE `chart_of_accounts` ADD INDEX `chart_of_accounts_parent_account_code_index` (`parent_account_code`)'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
-- APPLY ON PRODUCTION: optional, speeds up the chart of accounts tree and balance roll-up

-- -----------------------------------------------------------------------------
-- 47. Profit & loss period snapshots (Financial reports → Profit & loss)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `profit_loss_snapshots` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `label` varchar(200) NOT NULL,
  `period_preset` varchar(40) NOT NULL DEFAULT 'custom',
  `period_from` date NOT NULL,
  `period_to` date NOT NULL,
  `view_mode` varchar(20) NOT NULL DEFAULT 'standard',
  `total_revenue` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_expenses` decimal(18,2) NOT NULL DEFAULT 0.00,
  `net_income` decimal(18,2) NOT NULL DEFAULT 0.00,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`payload`)),
  `saved_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `profit_loss_snapshots_period_from_period_to_index` (`period_from`,`period_to`),
  KEY `profit_loss_snapshots_created_at_index` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- APPLY ON PRODUCTION: P&L historical snapshots under Financial reports

-- -----------------------------------------------------------------------------
-- 48. HR staff performance appraisals
--     (2026_10_08_000001_create_hr_performance_appraisal_tables)
--     Quarterly cycle: employee goals → supervisor → calibration → HR sign-off.
--     Safe to re-run: CREATE TABLE IF NOT EXISTS.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `hr_appraisal_cycles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(200) NOT NULL,
  `fiscal_year` smallint(5) unsigned NOT NULL,
  `quarter` tinyint(3) unsigned NOT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `status` varchar(40) NOT NULL DEFAULT 'draft',
  `initiated_by` bigint(20) unsigned DEFAULT NULL,
  `instructions` text DEFAULT NULL,
  `calibration_notes` text DEFAULT NULL,
  `opened_at` datetime DEFAULT NULL,
  `calibration_started_at` datetime DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hr_appraisal_cycles_fiscal_year_quarter_unique` (`fiscal_year`,`quarter`),
  KEY `hr_appraisal_cycles_initiated_by_foreign` (`initiated_by`),
  KEY `hr_appraisal_cycles_status_index` (`status`),
  CONSTRAINT `hr_appraisal_cycles_initiated_by_foreign` FOREIGN KEY (`initiated_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hr_corporate_goals` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `cycle_id` bigint(20) unsigned DEFAULT NULL,
  `parent_id` bigint(20) unsigned DEFAULT NULL,
  `code` varchar(50) DEFAULT NULL,
  `title` varchar(300) NOT NULL,
  `description` text DEFAULT NULL,
  `role_scope` varchar(40) NOT NULL DEFAULT 'all',
  `scope_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`scope_values`)),
  `weight_hint` decimal(5,2) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hr_corporate_goals_cycle_id_foreign` (`cycle_id`),
  KEY `hr_corporate_goals_parent_id_foreign` (`parent_id`),
  KEY `hr_corporate_goals_created_by_foreign` (`created_by`),
  KEY `hr_corporate_goals_is_active_role_scope_index` (`is_active`,`role_scope`),
  CONSTRAINT `hr_corporate_goals_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_corporate_goals_cycle_id_foreign` FOREIGN KEY (`cycle_id`) REFERENCES `hr_appraisal_cycles` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_corporate_goals_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `hr_corporate_goals` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hr_appraisals` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `appraisal_number` varchar(50) NOT NULL,
  `cycle_id` bigint(20) unsigned NOT NULL,
  `staff_id` bigint(20) unsigned NOT NULL,
  `line_manager_id` bigint(20) unsigned DEFAULT NULL,
  `department_id` bigint(20) unsigned DEFAULT NULL,
  `job_title_snapshot` varchar(200) DEFAULT NULL,
  `job_description_snapshot` text DEFAULT NULL,
  `status` varchar(40) NOT NULL DEFAULT 'draft_goals',
  `objectives_score` decimal(4,2) DEFAULT NULL,
  `competencies_score` decimal(4,2) DEFAULT NULL,
  `overall_score` decimal(4,2) DEFAULT NULL,
  `calibrated_score` decimal(4,2) DEFAULT NULL,
  `overall_rating` varchar(50) DEFAULT NULL,
  `strengths` text DEFAULT NULL,
  `development_areas` text DEFAULT NULL,
  `training_recommendations` text DEFAULT NULL,
  `employee_self_comments` text DEFAULT NULL,
  `manager_objectives_comments` text DEFAULT NULL,
  `manager_competencies_comments` text DEFAULT NULL,
  `hr_comments` text DEFAULT NULL,
  `calibration_reason` text DEFAULT NULL,
  `staff_agrees` tinyint(1) NOT NULL DEFAULT 0,
  `goals_submitted_at` datetime DEFAULT NULL,
  `goals_approved_at` datetime DEFAULT NULL,
  `goals_approved_by` bigint(20) unsigned DEFAULT NULL,
  `self_submitted_at` datetime DEFAULT NULL,
  `manager_submitted_at` datetime DEFAULT NULL,
  `manager_reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `calibrated_at` datetime DEFAULT NULL,
  `calibrated_by` bigint(20) unsigned DEFAULT NULL,
  `hr_signed_at` datetime DEFAULT NULL,
  `hr_signed_by` bigint(20) unsigned DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hr_appraisals_cycle_id_staff_id_unique` (`cycle_id`,`staff_id`),
  UNIQUE KEY `hr_appraisals_appraisal_number_unique` (`appraisal_number`),
  KEY `hr_appraisals_line_manager_id_foreign` (`line_manager_id`),
  KEY `hr_appraisals_department_id_foreign` (`department_id`),
  KEY `hr_appraisals_goals_approved_by_foreign` (`goals_approved_by`),
  KEY `hr_appraisals_manager_reviewed_by_foreign` (`manager_reviewed_by`),
  KEY `hr_appraisals_calibrated_by_foreign` (`calibrated_by`),
  KEY `hr_appraisals_hr_signed_by_foreign` (`hr_signed_by`),
  KEY `hr_appraisals_status_line_manager_id_index` (`status`,`line_manager_id`),
  KEY `hr_appraisals_staff_id_index` (`staff_id`),
  CONSTRAINT `hr_appraisals_calibrated_by_foreign` FOREIGN KEY (`calibrated_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_appraisals_cycle_id_foreign` FOREIGN KEY (`cycle_id`) REFERENCES `hr_appraisal_cycles` (`id`),
  CONSTRAINT `hr_appraisals_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_appraisals_goals_approved_by_foreign` FOREIGN KEY (`goals_approved_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_appraisals_hr_signed_by_foreign` FOREIGN KEY (`hr_signed_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_appraisals_line_manager_id_foreign` FOREIGN KEY (`line_manager_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_appraisals_manager_reviewed_by_foreign` FOREIGN KEY (`manager_reviewed_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_appraisals_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hr_appraisal_goals` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `appraisal_id` bigint(20) unsigned NOT NULL,
  `sort_order` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `goal_type` varchar(40) NOT NULL DEFAULT 'personal',
  `corporate_goal_id` bigint(20) unsigned DEFAULT NULL,
  `title` varchar(300) NOT NULL,
  `description` text DEFAULT NULL,
  `smart_specific` text DEFAULT NULL,
  `smart_measurable` text DEFAULT NULL,
  `smart_achievable` text DEFAULT NULL,
  `smart_relevant` text DEFAULT NULL,
  `smart_timebound` text DEFAULT NULL,
  `target_date` date DEFAULT NULL,
  `weight` decimal(5,2) NOT NULL DEFAULT 0.00,
  `employee_achievement` text DEFAULT NULL,
  `self_rating` tinyint(3) unsigned DEFAULT NULL,
  `manager_rating` tinyint(3) unsigned DEFAULT NULL,
  `manager_comments` text DEFAULT NULL,
  `status` varchar(40) NOT NULL DEFAULT 'draft',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hr_appraisal_goals_corporate_goal_id_foreign` (`corporate_goal_id`),
  KEY `hr_appraisal_goals_appraisal_id_sort_order_index` (`appraisal_id`,`sort_order`),
  CONSTRAINT `hr_appraisal_goals_appraisal_id_foreign` FOREIGN KEY (`appraisal_id`) REFERENCES `hr_appraisals` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hr_appraisal_goals_corporate_goal_id_foreign` FOREIGN KEY (`corporate_goal_id`) REFERENCES `hr_corporate_goals` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hr_appraisal_competencies` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `appraisal_id` bigint(20) unsigned NOT NULL,
  `category` varchar(40) NOT NULL,
  `competency_key` varchar(80) NOT NULL,
  `competency_label` varchar(200) NOT NULL,
  `is_applicable` tinyint(1) NOT NULL DEFAULT 1,
  `self_rating` tinyint(3) unsigned DEFAULT NULL,
  `manager_rating` tinyint(3) unsigned DEFAULT NULL,
  `comments` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hr_appraisal_competencies_appraisal_id_competency_key_unique` (`appraisal_id`,`competency_key`),
  CONSTRAINT `hr_appraisal_competencies_appraisal_id_foreign` FOREIGN KEY (`appraisal_id`) REFERENCES `hr_appraisals` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- APPLY ON PRODUCTION: HR quarterly performance appraisals (self → manager → HR)


-- =============================================================================
-- Section 49 Meeting minutes (Administration)
-- =============================================================================

CREATE TABLE IF NOT EXISTS `admin_meeting_minutes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `minute_code` varchar(40) NOT NULL,
  `title` varchar(300) NOT NULL,
  `meeting_date` date NOT NULL,
  `meeting_time` time DEFAULT NULL,
  `venue` varchar(255) DEFAULT NULL,
  `document_path` varchar(500) NOT NULL,
  `original_filename` varchar(255) DEFAULT NULL,
  `mime_type` varchar(120) DEFAULT NULL,
  `file_size` bigint(20) unsigned DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `uploaded_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `admin_meeting_minutes_minute_code_unique` (`minute_code`),
  KEY `admin_meeting_minutes_meeting_date_index` (`meeting_date`),
  KEY `admin_meeting_minutes_uploaded_by_foreign` (`uploaded_by`),
  CONSTRAINT `admin_meeting_minutes_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- APPLY ON PRODUCTION: Administration meeting minutes uploads

-- =============================================================================
-- Section 50 Leave coverage accept/decline
-- =============================================================================

-- Add response columns (safe re-run on MariaDB 10.3+)
SET @tich_col := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'leave_request_coverages' AND COLUMN_NAME = 'responded_at'
);
SET @tich_sql := IF(@tich_col = 0,
  'ALTER TABLE `leave_request_coverages` ADD COLUMN `responded_at` timestamp NULL DEFAULT NULL AFTER `notified_at`',
  'SELECT 1');
PREPARE tich_stmt FROM @tich_sql; EXECUTE tich_stmt; DEALLOCATE PREPARE tich_stmt;

SET @tich_col := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'leave_request_coverages' AND COLUMN_NAME = 'response_notes'
);
SET @tich_sql := IF(@tich_col = 0,
  'ALTER TABLE `leave_request_coverages` ADD COLUMN `response_notes` varchar(1000) DEFAULT NULL AFTER `responded_at`',
  'SELECT 1');
PREPARE tich_stmt FROM @tich_sql; EXECUTE tich_stmt; DEALLOCATE PREPARE tich_stmt;

UPDATE `leave_request_coverages` c
INNER JOIN `leave_requests` lr ON lr.id = c.leave_request_id
SET c.status = 'pending',
    c.responded_at = NULL,
    c.response_notes = NULL,
    c.updated_at = NOW()
WHERE c.status = 'accepted'
  AND c.access_granted_at IS NULL
  AND lr.overall_status IN ('pending_hr', 'returned');
-- APPLY ON PRODUCTION: leave stand-in accept/decline + reopen pending covers

-- -----------------------------------------------------------------------------
-- 48. Account expense distributions (Chart of accounts → child account → Record expense)
--     Check-style expense entry form per child account; each line posts to the
--     journal so parent roll-up, trial balance and P&L move automatically.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `account_expense_entries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `account_code` varchar(30) NOT NULL,
  `reference_no` varchar(30) NOT NULL,
  `expense_date` date NOT NULL,
  `payee_name` varchar(200) DEFAULT NULL,
  `address` varchar(500) DEFAULT NULL,
  `memo` varchar(500) DEFAULT NULL,
  `class` varchar(100) DEFAULT NULL,
  `currency` varchar(3) NOT NULL DEFAULT 'KES',
  `exchange_rate` decimal(18,6) NOT NULL DEFAULT '1.000000',
  `amount` decimal(18,2) NOT NULL DEFAULT '0.00',
  `vat_amount` decimal(18,2) NOT NULL DEFAULT '0.00',
  `supplier_vat_code` varchar(50) DEFAULT NULL,
  `credit_account_code` varchar(30) DEFAULT NULL,
  `recorded_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `account_expense_entries_account_code_expense_date_index` (`account_code`,`expense_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- APPLY ON PRODUCTION: expense distributions recorded on child chart accounts

-- -----------------------------------------------------------------------------
-- 49. Account expense entries: increase / decrease direction
--     "Record transaction" on a child chart account can now either add to or
--     reduce the account (and its parent rolls up the same way). Existing rows
--     default to 'increase', the side they were already posted on, so no
--     historical figure moves.
--     If MySQL reports #1060 Duplicate column name 'direction', the column is
--     already there and this statement can be skipped.
-- -----------------------------------------------------------------------------
ALTER TABLE `account_expense_entries`
  ADD COLUMN `direction` varchar(10) NOT NULL DEFAULT 'increase' AFTER `amount`;
-- APPLY ON PRODUCTION: increase/decrease direction on child account transactions

-- -----------------------------------------------------------------------------
-- 50. Admissions: two next of kin / emergency contacts per student
--     The first contact is required, the second is optional. Contacts for the
--     student live in student_next_of_kin (already in production.sql); these four
--     columns let the public application form capture the second contact before the
--     student record exists.
--     Each statement is separate on purpose: if MySQL reports
--     #1060 Duplicate column name, that column is already there - skip that one
--     statement and run the rest.
-- -----------------------------------------------------------------------------
ALTER TABLE `applicants` ADD COLUMN `next_of_kin2_name` varchar(300) DEFAULT NULL;
ALTER TABLE `applicants` ADD COLUMN `next_of_kin2_relationship` varchar(50) DEFAULT NULL;
ALTER TABLE `applicants` ADD COLUMN `next_of_kin2_phone` varchar(30) DEFAULT NULL;
ALTER TABLE `applicants` ADD COLUMN `next_of_kin2_address` varchar(500) DEFAULT NULL;

-- The table the admission form writes both contacts into (safe to re-run).
CREATE TABLE IF NOT EXISTS `student_next_of_kin` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint(20) unsigned NOT NULL,
  `full_name` varchar(300) COLLATE utf8mb4_unicode_ci NOT NULL,
  `relationship` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone_number` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `alt_phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `physical_address` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `occupation` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_by` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `student_next_of_kin_student_id_foreign` (`student_id`),
  CONSTRAINT `student_next_of_kin_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- APPLY ON PRODUCTION: second next of kin contact on admissions

-- -----------------------------------------------------------------------------
-- 51. Staff attendance: clock-in campus / community college selection
--     (2026_10_20_120000_add_clock_in_campus_to_staff_attendance)
--     Employee/mobile clock-in when on campus: selected site or "Other" text.
-- -----------------------------------------------------------------------------
ALTER TABLE `staff_attendance`
    ADD COLUMN IF NOT EXISTS `clock_in_campus_id` bigint(20) unsigned NULL DEFAULT NULL AFTER `field_project_name`,
    ADD COLUMN IF NOT EXISTS `clock_in_campus_other` varchar(300) NULL DEFAULT NULL AFTER `clock_in_campus_id`;

SET @tich_fk_sql := (
    SELECT IF(
        EXISTS(
            SELECT 1 FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'staff_attendance'
              AND INDEX_NAME = 'staff_attendance_clock_in_campus_id_foreign'
        ),
        'SELECT 1',
        'ALTER TABLE `staff_attendance` ADD KEY `staff_attendance_clock_in_campus_id_foreign` (`clock_in_campus_id`)'
    )
);
PREPARE tich_fk_stmt FROM @tich_fk_sql; EXECUTE tich_fk_stmt; DEALLOCATE PREPARE tich_fk_stmt;

SET @tich_fk_sql := (
    SELECT IF(
        EXISTS(
            SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
            WHERE CONSTRAINT_SCHEMA = DATABASE()
              AND TABLE_NAME = 'staff_attendance'
              AND CONSTRAINT_NAME = 'staff_attendance_clock_in_campus_id_foreign'
        ),
        'SELECT 1',
        'ALTER TABLE `staff_attendance` ADD CONSTRAINT `staff_attendance_clock_in_campus_id_foreign` FOREIGN KEY (`clock_in_campus_id`) REFERENCES `campuses` (`id`) ON DELETE SET NULL'
    )
);
PREPARE tich_fk_stmt FROM @tich_fk_sql; EXECUTE tich_fk_stmt; DEALLOCATE PREPARE tich_fk_stmt;
-- APPLY ON PRODUCTION: clock-in campus / community college on staff_attendance

-- -----------------------------------------------------------------------------
-- 52. Unit allocations: a department HOD requests the lecturer, Academics approves
--     Migration 2026_10_20_120000_add_approval_workflow_to_unit_allocations_table
--     A request waits with is_active = 0, so no lecturer, timetable or attendance
--     screen picks it up until Academics signs it off.
-- -----------------------------------------------------------------------------
ALTER TABLE `unit_allocations`
    ADD COLUMN IF NOT EXISTS `program_id` bigint(20) unsigned NULL AFTER `unit_id`,
    ADD COLUMN IF NOT EXISTS `status` varchar(30) NOT NULL DEFAULT 'approved' AFTER `campus_id`,
    ADD COLUMN IF NOT EXISTS `submitted_by` bigint(20) unsigned NULL AFTER `status`,
    ADD COLUMN IF NOT EXISTS `submitted_at` timestamp NULL AFTER `submitted_by`,
    ADD COLUMN IF NOT EXISTS `approved_by` bigint(20) unsigned NULL AFTER `submitted_at`,
    ADD COLUMN IF NOT EXISTS `approved_at` timestamp NULL AFTER `approved_by`,
    ADD COLUMN IF NOT EXISTS `approval_comments` varchar(500) NULL AFTER `approved_at`;

CREATE INDEX IF NOT EXISTS `unit_allocations_program_id_index` ON `unit_allocations` (`program_id`);
CREATE INDEX IF NOT EXISTS `unit_allocations_status_index` ON `unit_allocations` (`status`);

-- Rows already switched off with no approval trail were retired, not approved.
UPDATE `unit_allocations`
SET `status` = 'removed'
WHERE `is_active` = 0
  AND `approved_at` IS NULL
  AND `submitted_at` IS NULL;

-- -----------------------------------------------------------------------------
-- 53. Timetable sessions: in-person (default) vs online + manual room allocation
--     Migration 2026_10_21_120000_add_timetable_upload_columns (delivery_mode)
-- -----------------------------------------------------------------------------
ALTER TABLE `program_timetable_sessions`
    ADD COLUMN IF NOT EXISTS `delivery_mode` varchar(20) NOT NULL DEFAULT 'physical' AFTER `session_type`;

UPDATE `program_timetable_sessions`
SET `delivery_mode` = 'physical'
WHERE `delivery_mode` IS NULL OR TRIM(`delivery_mode`) = '';

-- -----------------------------------------------------------------------------
-- 54. Disciplinary case HR correspondence log
--     Migration 2026_10_30_120000_create_disciplinary_correspondences_table
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `disciplinary_correspondences` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `disciplinary_case_id` bigint unsigned NOT NULL,
    `recipient_staff_id` bigint unsigned NOT NULL,
    `sent_by_user_id` bigint unsigned NOT NULL,
    `subject` varchar(200) NOT NULL,
    `body` text NOT NULL,
    `emailed_at` timestamp NULL DEFAULT NULL,
    `notified_at` timestamp NULL DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `disc_corr_case_created_idx` (`disciplinary_case_id`, `created_at`),
    CONSTRAINT `disciplinary_correspondences_disciplinary_case_id_foreign` FOREIGN KEY (`disciplinary_case_id`) REFERENCES `disciplinary_cases` (`id`) ON DELETE CASCADE,
    CONSTRAINT `disciplinary_correspondences_recipient_staff_id_foreign` FOREIGN KEY (`recipient_staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE,
    CONSTRAINT `disciplinary_correspondences_sent_by_user_id_foreign` FOREIGN KEY (`sent_by_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;






-- -----------------------------------------------------------------------------
-- 55. Institutional tiered programmes (Certificate → Diploma → Advanced Diploma)
--     Migration 2026_11_02_120000_add_tiered_program_support
-- -----------------------------------------------------------------------------
ALTER TABLE `academic_programs`
    ADD COLUMN IF NOT EXISTS `is_tiered` tinyint(1) NOT NULL DEFAULT 0 AFTER `curriculum_format`,
    ADD COLUMN IF NOT EXISTS `tier_semester_months` tinyint unsigned NULL AFTER `is_tiered`;

CREATE TABLE IF NOT EXISTS `program_tiers` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `program_id` bigint unsigned NOT NULL,
    `tier_key` varchar(32) NOT NULL,
    `tier_order` tinyint unsigned NOT NULL,
    `cumulative_months` smallint unsigned NOT NULL,
    `learning_outcomes` text NULL,
    `marketing_summary` text NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `program_tiers_program_id_tier_key_unique` (`program_id`, `tier_key`),
    UNIQUE KEY `program_tiers_program_id_tier_order_unique` (`program_id`, `tier_order`),
    CONSTRAINT `program_tiers_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `academic_programs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `program_units`
    ADD COLUMN IF NOT EXISTS `program_tier` varchar(32) NULL AFTER `semester`;

ALTER TABLE `applicants`
    ADD COLUMN IF NOT EXISTS `program_tier` varchar(32) NULL AFTER `program_id`;

ALTER TABLE `students`
    ADD COLUMN IF NOT EXISTS `program_tier` varchar(32) NULL AFTER `program_id`,
    ADD COLUMN IF NOT EXISTS `program_tier_history` json NULL AFTER `program_tier`,
    ADD COLUMN IF NOT EXISTS `paid_program_tiers` json NULL AFTER `program_tier_history`;

ALTER TABLE `fee_structures`
    ADD COLUMN IF NOT EXISTS `program_tier` varchar(32) NULL AFTER `program_id`;

-- Allow one fee row per programme tier per academic year (tiered programmes).
SET @fee_unique_old := (
    SELECT COUNT(*) FROM information_schema.statistics
    WHERE table_schema = DATABASE() AND table_name = 'fee_structures'
      AND index_name = 'fee_struct_program_year_unique'
);
SET @sql_fee_drop := IF(@fee_unique_old > 0,
    'ALTER TABLE `fee_structures` DROP INDEX `fee_struct_program_year_unique`',
    'SELECT 1');
PREPARE stmt_fee_drop FROM @sql_fee_drop;
EXECUTE stmt_fee_drop;
DEALLOCATE PREPARE stmt_fee_drop;

SET @fee_unique_new := (
    SELECT COUNT(*) FROM information_schema.statistics
    WHERE table_schema = DATABASE() AND table_name = 'fee_structures'
      AND index_name = 'fee_struct_program_year_tier_unique'
);
SET @sql_fee_add := IF(@fee_unique_new = 0,
    'ALTER TABLE `fee_structures` ADD UNIQUE KEY `fee_struct_program_year_tier_unique` (`program_id`, `academic_year_id`, `program_tier`)',
    'SELECT 1');
PREPARE stmt_fee_add FROM @sql_fee_add;
EXECUTE stmt_fee_add;
DEALLOCATE PREPARE stmt_fee_add;

-- Timetable cycle columns (week/month postings within a semester).
SET @pt_has_cycle_type := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'program_timetables'
      AND column_name = 'cycle_type'
);
SET @sql_pt_cycle_type := IF(@pt_has_cycle_type = 0,
    'ALTER TABLE `program_timetables` ADD COLUMN `cycle_type` varchar(20) NULL AFTER `timetable_kind`',
    'SELECT 1');
PREPARE stmt_pt_cycle_type FROM @sql_pt_cycle_type;
EXECUTE stmt_pt_cycle_type;
DEALLOCATE PREPARE stmt_pt_cycle_type;

SET @pt_has_cycle_no := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'program_timetables'
      AND column_name = 'cycle_no'
);
SET @sql_pt_cycle_no := IF(@pt_has_cycle_no = 0,
    'ALTER TABLE `program_timetables` ADD COLUMN `cycle_no` smallint unsigned NULL AFTER `cycle_type`',
    'SELECT 1');
PREPARE stmt_pt_cycle_no FROM @sql_pt_cycle_no;
EXECUTE stmt_pt_cycle_no;
DEALLOCATE PREPARE stmt_pt_cycle_no;

CREATE TABLE IF NOT EXISTS `student_application_document_submissions` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `student_id` bigint(20) unsigned NOT NULL,
    `applicant_id` bigint(20) unsigned NOT NULL,
    `application_document_id` bigint(20) unsigned DEFAULT NULL,
    `document_type` varchar(50) NOT NULL,
    `file_path` varchar(500) NOT NULL,
    `original_filename` varchar(255) NOT NULL,
    `mime_type` varchar(100) NOT NULL,
    `status` varchar(30) NOT NULL DEFAULT 'pending',
    `student_notes` text DEFAULT NULL,
    `reviewer_notes` text DEFAULT NULL,
    `uploaded_by_user_id` bigint(20) unsigned NOT NULL,
    `reviewed_by_user_id` bigint(20) unsigned DEFAULT NULL,
    `reviewed_at` timestamp NULL DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `student_app_doc_sub_status_created_index` (`status`, `created_at`),
    KEY `student_app_doc_sub_student_status_index` (`student_id`, `status`),
    KEY `student_app_doc_sub_student_id_foreign` (`student_id`),
    KEY `student_app_doc_sub_applicant_id_foreign` (`applicant_id`),
    KEY `student_app_doc_sub_application_document_id_foreign` (`application_document_id`),
    KEY `student_app_doc_sub_uploaded_by_user_id_foreign` (`uploaded_by_user_id`),
    KEY `student_app_doc_sub_reviewed_by_user_id_foreign` (`reviewed_by_user_id`),
    CONSTRAINT `student_app_doc_sub_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
    CONSTRAINT `student_app_doc_sub_applicant_id_foreign` FOREIGN KEY (`applicant_id`) REFERENCES `applicants` (`id`) ON DELETE CASCADE,
    CONSTRAINT `student_app_doc_sub_application_document_id_foreign` FOREIGN KEY (`application_document_id`) REFERENCES `application_documents` (`id`) ON DELETE SET NULL,
    CONSTRAINT `student_app_doc_sub_uploaded_by_user_id_foreign` FOREIGN KEY (`uploaded_by_user_id`) REFERENCES `users` (`id`),
    CONSTRAINT `student_app_doc_sub_reviewed_by_user_id_foreign` FOREIGN KEY (`reviewed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Mobile app download releases (ICT uploads → public /mobile-app)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `mobile_app_releases` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `platform` varchar(20) NOT NULL,
    `version_label` varchar(50) NOT NULL,
    `build_number` int unsigned DEFAULT NULL,
    `storage_path` varchar(500) DEFAULT NULL,
    `original_filename` varchar(255) DEFAULT NULL,
    `file_size` bigint unsigned DEFAULT NULL,
    `external_url` varchar(500) DEFAULT NULL,
    `release_notes` text DEFAULT NULL,
    `is_published` tinyint(1) NOT NULL DEFAULT 1,
    `uploaded_by_user_id` bigint(20) unsigned DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `mobile_app_releases_platform_published_created_index` (`platform`, `is_published`, `created_at`),
    KEY `mobile_app_releases_uploaded_by_user_id_foreign` (`uploaded_by_user_id`),
    CONSTRAINT `mobile_app_releases_uploaded_by_user_id_foreign` FOREIGN KEY (`uploaded_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Mobile app first sign-in: email OTP gate (migration 2026_11_17_120000)
-- -----------------------------------------------------------------------------
SET @u_has_mobile_app_verified := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'users'
      AND column_name = 'mobile_app_verified_at'
);
SET @sql_u_mobile_app_verified := IF(@u_has_mobile_app_verified = 0,
    'ALTER TABLE `users` ADD COLUMN `mobile_app_verified_at` timestamp NULL DEFAULT NULL AFTER `last_login_at`',
    'SELECT 1');
PREPARE stmt_u_mobile_app_verified FROM @sql_u_mobile_app_verified;
EXECUTE stmt_u_mobile_app_verified;
DEALLOCATE PREPARE stmt_u_mobile_app_verified;

-- -----------------------------------------------------------------------------
-- e-Fundi student opportunities (migration 2026_11_18_110000)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `efundi_opportunities` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `title` varchar(255) NOT NULL,
    `slug` varchar(255) NOT NULL,
    `opportunity_type` varchar(32) NOT NULL,
    `opportunity_scope` varchar(20) NOT NULL DEFAULT 'external',
    `job_vacancy_id` bigint(20) unsigned DEFAULT NULL,
    `organization_name` varchar(255) DEFAULT NULL,
    `location` varchar(255) DEFAULT NULL,
    `summary` text DEFAULT NULL,
    `description` longtext DEFAULT NULL,
    `application_url` varchar(500) DEFAULT NULL,
    `application_email` varchar(255) DEFAULT NULL,
    `application_deadline` date DEFAULT NULL,
    `is_published` tinyint(1) NOT NULL DEFAULT 0,
    `published_at` timestamp NULL DEFAULT NULL,
    `posted_via` varchar(20) NOT NULL,
    `posted_by_user_id` bigint(20) unsigned DEFAULT NULL,
    `students_notified_at` timestamp NULL DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `efundi_opportunities_slug_unique` (`slug`),
    KEY `efundi_opportunities_is_published_application_deadline_index` (`is_published`, `application_deadline`),
    KEY `efundi_opportunities_opportunity_type_index` (`opportunity_type`),
    KEY `efundi_opportunities_posted_by_user_id_foreign` (`posted_by_user_id`),
    KEY `efundi_opportunities_job_vacancy_id_foreign` (`job_vacancy_id`),
    CONSTRAINT `efundi_opportunities_posted_by_user_id_foreign` FOREIGN KEY (`posted_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `efundi_opportunities_job_vacancy_id_foreign` FOREIGN KEY (`job_vacancy_id`) REFERENCES `job_vacancies` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `efundi_opportunities`
    ADD COLUMN IF NOT EXISTS `opportunity_scope` varchar(20) NOT NULL DEFAULT 'external' AFTER `opportunity_type`,
    ADD COLUMN IF NOT EXISTS `job_vacancy_id` bigint(20) unsigned DEFAULT NULL AFTER `opportunity_scope`;

-- -----------------------------------------------------------------------------
-- Kenya payroll statutory settings (migration 2026_11_19_120000)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `payroll_kenya_statutory_settings` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `nssf_rate_percent` decimal(7,4) NOT NULL DEFAULT 6.0000,
    `nssf_tier1_ceiling` decimal(12,2) NOT NULL DEFAULT 9000.00,
    `nssf_tier1_max_employee` decimal(12,2) NOT NULL DEFAULT 540.00,
    `nssf_tier2_ceiling` decimal(12,2) NOT NULL DEFAULT 108000.00,
    `nssf_tier2_max_employee` decimal(12,2) NOT NULL DEFAULT 5940.00,
    `nssf_max_employee` decimal(12,2) NOT NULL DEFAULT 6480.00,
    `shif_rate_percent` decimal(7,4) NOT NULL DEFAULT 2.7500,
    `shif_monthly_floor` decimal(12,2) NOT NULL DEFAULT 300.00,
    `shif_floor_applies_up_to_gross` decimal(12,2) NOT NULL DEFAULT 10909.00,
    `ahl_rate_percent` decimal(7,4) NOT NULL DEFAULT 1.5000,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `payroll_kenya_statutory_settings` (
    `id`,
    `nssf_rate_percent`,
    `nssf_tier1_ceiling`,
    `nssf_tier1_max_employee`,
    `nssf_tier2_ceiling`,
    `nssf_tier2_max_employee`,
    `nssf_max_employee`,
    `shif_rate_percent`,
    `shif_monthly_floor`,
    `shif_floor_applies_up_to_gross`,
    `ahl_rate_percent`,
    `created_at`,
    `updated_at`
)
SELECT
    1,
    6.0000,
    9000.00,
    540.00,
    108000.00,
    5940.00,
    6480.00,
    2.7500,
    300.00,
    10909.00,
    1.5000,
    NOW(),
    NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `payroll_kenya_statutory_settings` LIMIT 1);

-- -----------------------------------------------------------------------------
-- Kenya payroll statutory brackets (migration 2026_11_19_140000)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `payroll_statutory_brackets` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `scheme` varchar(16) NOT NULL,
    `label` varchar(120) NOT NULL,
    `min_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
    `max_amount` decimal(12,2) DEFAULT NULL,
    `calculation` varchar(24) NOT NULL DEFAULT 'percent',
    `rate_percent` decimal(7,4) DEFAULT NULL,
    `fixed_amount` decimal(12,2) DEFAULT NULL,
    `cap_amount` decimal(12,2) DEFAULT NULL,
    `display_order` smallint(5) unsigned NOT NULL DEFAULT 0,
    `is_active` tinyint(1) NOT NULL DEFAULT 1,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `payroll_statutory_brackets_scheme_display_order_index` (`scheme`,`display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `payroll_statutory_brackets` (`scheme`, `label`, `min_amount`, `max_amount`, `calculation`, `rate_percent`, `fixed_amount`, `cap_amount`, `display_order`, `is_active`, `created_at`, `updated_at`)
SELECT 'nssf', 'Tier I (pensionable up to KES 9,000)', 0.00, 9000.00, 'percent_capped', 6.0000, NULL, 540.00, 1, 1, NOW(), NOW()
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `payroll_statutory_brackets` WHERE `scheme` = 'nssf' LIMIT 1);

INSERT INTO `payroll_statutory_brackets` (`scheme`, `label`, `min_amount`, `max_amount`, `calculation`, `rate_percent`, `fixed_amount`, `cap_amount`, `display_order`, `is_active`, `created_at`, `updated_at`)
SELECT 'nssf', 'Tier II (KES 9,001 – 108,000)', 9001.00, 108000.00, 'percent_capped', 6.0000, NULL, 5940.00, 2, 1, NOW(), NOW()
FROM DUAL WHERE (SELECT COUNT(*) FROM `payroll_statutory_brackets` WHERE `scheme` = 'nssf') < 2;

INSERT INTO `payroll_statutory_brackets` (`scheme`, `label`, `min_amount`, `max_amount`, `calculation`, `rate_percent`, `fixed_amount`, `cap_amount`, `display_order`, `is_active`, `created_at`, `updated_at`)
SELECT 'shif', 'Minimum contribution (low gross)', 0.00, 10909.00, 'fixed', NULL, 300.00, NULL, 1, 1, NOW(), NOW()
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `payroll_statutory_brackets` WHERE `scheme` = 'shif' LIMIT 1);

INSERT INTO `payroll_statutory_brackets` (`scheme`, `label`, `min_amount`, `max_amount`, `calculation`, `rate_percent`, `fixed_amount`, `cap_amount`, `display_order`, `is_active`, `created_at`, `updated_at`)
SELECT 'shif', 'Percentage of gross', 10910.00, NULL, 'percent_floor', 2.7500, 300.00, NULL, 2, 1, NOW(), NOW()
FROM DUAL WHERE (SELECT COUNT(*) FROM `payroll_statutory_brackets` WHERE `scheme` = 'shif') < 2;

INSERT INTO `payroll_statutory_brackets` (`scheme`, `label`, `min_amount`, `max_amount`, `calculation`, `rate_percent`, `fixed_amount`, `cap_amount`, `display_order`, `is_active`, `created_at`, `updated_at`)
SELECT 'ahl', 'All gross cash pay', 0.00, NULL, 'percent', 1.5000, NULL, NULL, 1, 1, NOW(), NOW()
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `payroll_statutory_brackets` WHERE `scheme` = 'ahl' LIMIT 1);







-- -----------------------------------------------------------------------------
-- Offboarding exit questionnaires (migration 2026_11_23_120000)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `offboarding_questionnaire_templates` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `title` varchar(200) NOT NULL,
    `description` text DEFAULT NULL,
    `employment_categories` json NOT NULL,
    `is_active` tinyint(1) NOT NULL DEFAULT 1,
    `created_by_user_id` bigint(20) unsigned DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `offboarding_questionnaire_templates_created_by_user_id_foreign` (`created_by_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `offboarding_questionnaire_questions` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `template_id` bigint(20) unsigned NOT NULL,
    `question_text` varchar(1000) NOT NULL,
    `input_type` varchar(32) NOT NULL DEFAULT 'textarea',
    `options` json DEFAULT NULL,
    `is_required` tinyint(1) NOT NULL DEFAULT 1,
    `display_order` smallint(5) unsigned NOT NULL DEFAULT 0,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `ob_q_questions_tpl_order_idx` (`template_id`,`display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `offboarding_questionnaire_invitations` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `staff_id` bigint(20) unsigned NOT NULL,
    `template_id` bigint(20) unsigned NOT NULL,
    `staff_contract_id` bigint(20) unsigned DEFAULT NULL,
    `status` varchar(32) NOT NULL DEFAULT 'pending',
    `submission_channel` varchar(16) DEFAULT NULL,
    `prefill_snapshot` json NOT NULL,
    `sent_by_user_id` bigint(20) unsigned DEFAULT NULL,
    `sent_at` timestamp NULL DEFAULT NULL,
    `submitted_at` timestamp NULL DEFAULT NULL,
    `hr_acknowledged_at` timestamp NULL DEFAULT NULL,
    `paper_file_path` varchar(500) DEFAULT NULL,
    `paper_file_original_name` varchar(255) DEFAULT NULL,
    `paper_upload_notes` text DEFAULT NULL,
    `paper_uploaded_by_user_id` bigint(20) unsigned DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `ob_q_inv_staff_status_idx` (`staff_id`,`status`),
    KEY `ob_q_inv_status_sub_idx` (`status`,`submitted_at`),
    KEY `ob_q_inv_paper_uploader_fk` (`paper_uploaded_by_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `offboarding_questionnaire_answers` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `invitation_id` bigint(20) unsigned NOT NULL,
    `question_id` bigint(20) unsigned NOT NULL,
    `answer_text` text DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `offboarding_q_answer_unique` (`invitation_id`,`question_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Offboarding questionnaire: HR upload of paper/PDF offline forms
--     (migration 2026_12_01_120000_add_paper_upload_to_offboarding_questionnaire_invitations)
-- -----------------------------------------------------------------------------
ALTER TABLE `offboarding_questionnaire_invitations`
    ADD COLUMN IF NOT EXISTS `submission_channel` varchar(16) NULL DEFAULT NULL AFTER `status`,
    ADD COLUMN IF NOT EXISTS `paper_file_path` varchar(500) NULL DEFAULT NULL AFTER `hr_acknowledged_at`,
    ADD COLUMN IF NOT EXISTS `paper_file_original_name` varchar(255) NULL DEFAULT NULL AFTER `paper_file_path`,
    ADD COLUMN IF NOT EXISTS `paper_upload_notes` text NULL DEFAULT NULL AFTER `paper_file_original_name`,
    ADD COLUMN IF NOT EXISTS `paper_uploaded_by_user_id` bigint(20) unsigned NULL DEFAULT NULL AFTER `paper_upload_notes`;

-- Failed deploys may have attempted the too-long Laravel default constraint name (MySQL 64-char limit).
SET @tich_fk_sql := (
    SELECT IF(
        EXISTS(
            SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
            WHERE CONSTRAINT_SCHEMA = DATABASE()
              AND TABLE_NAME = 'offboarding_questionnaire_invitations'
              AND CONSTRAINT_NAME = 'offboarding_questionnaire_invitations_paper_uploaded_by_user_id_foreign'
        ),
        'ALTER TABLE `offboarding_questionnaire_invitations` DROP FOREIGN KEY `offboarding_questionnaire_invitations_paper_uploaded_by_user_id_foreign`',
        'SELECT 1'
    )
);
PREPARE tich_fk_stmt FROM @tich_fk_sql; EXECUTE tich_fk_stmt; DEALLOCATE PREPARE tich_fk_stmt;

SET @tich_fk_sql := (
    SELECT IF(
        EXISTS(
            SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
            WHERE CONSTRAINT_SCHEMA = DATABASE()
              AND TABLE_NAME = 'offboarding_questionnaire_invitations'
              AND CONSTRAINT_NAME = 'ob_q_inv_paper_uploader_fk'
        ),
        'SELECT 1',
        'ALTER TABLE `offboarding_questionnaire_invitations` ADD CONSTRAINT `ob_q_inv_paper_uploader_fk` FOREIGN KEY (`paper_uploaded_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL'
    )
);
PREPARE tich_fk_stmt FROM @tich_fk_sql; EXECUTE tich_fk_stmt; DEALLOCATE PREPARE tich_fk_stmt;

-- -----------------------------------------------------------------------------
-- 56. Procurement: asset/inventory item photos + receipt capture store
--     (2026_12_07_120000_add_image_paths_to_assets_and_inventory_items)
--     (2026_12_17_150000_create_procurement_receipts_table)
--     Hosts that only run this patches file (not a full production.sql refresh).
-- -----------------------------------------------------------------------------
ALTER TABLE `assets`
    ADD COLUMN IF NOT EXISTS `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`image_paths`)) AFTER `description`;

ALTER TABLE `inventory_items`
    ADD COLUMN IF NOT EXISTS `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`image_paths`)) AFTER `item_name`;

CREATE TABLE IF NOT EXISTS `procurement_receipts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `receipt_number` varchar(30) NOT NULL,
  `vendor_name` varchar(255) DEFAULT NULL,
  `receipt_date` date DEFAULT NULL,
  `amount` decimal(14,2) DEFAULT NULL,
  `currency` varchar(3) NOT NULL DEFAULT 'KES',
  `payment_method` varchar(30) DEFAULT NULL,
  `reference_number` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `file_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`file_paths`)),
  `capture_method` varchar(20) NOT NULL DEFAULT 'upload',
  `supplier_id` bigint(20) unsigned DEFAULT NULL,
  `recorded_by_staff_id` bigint(20) unsigned DEFAULT NULL,
  `recorded_by_user_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `procurement_receipts_receipt_number_unique` (`receipt_number`),
  KEY `procurement_receipts_supplier_id_foreign` (`supplier_id`),
  KEY `procurement_receipts_recorded_by_staff_id_foreign` (`recorded_by_staff_id`),
  KEY `procurement_receipts_recorded_by_user_id_foreign` (`recorded_by_user_id`),
  CONSTRAINT `procurement_receipts_recorded_by_staff_id_foreign` FOREIGN KEY (`recorded_by_staff_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `procurement_receipts_recorded_by_user_id_foreign` FOREIGN KEY (`recorded_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `procurement_receipts_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 57. Logistics module (fleet register + trip requests)
--     (2026_12_18_090000_create_logistics_tables)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `logistics_vehicles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `plate_number` varchar(32) NOT NULL,
  `make` varchar(120) NOT NULL,
  `model` varchar(120) NOT NULL,
  `color` varchar(80) DEFAULT NULL,
  `year_manufactured` smallint(5) unsigned DEFAULT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'available',
  `assigned_driver_staff_id` bigint(20) unsigned DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by_user_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `logistics_vehicles_plate_number_unique` (`plate_number`),
  KEY `logistics_vehicles_assigned_driver_staff_id_foreign` (`assigned_driver_staff_id`),
  KEY `logistics_vehicles_created_by_user_id_foreign` (`created_by_user_id`),
  CONSTRAINT `logistics_vehicles_assigned_driver_staff_id_foreign` FOREIGN KEY (`assigned_driver_staff_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `logistics_vehicles_created_by_user_id_foreign` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `logistics_vehicle_attachments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `vehicle_id` bigint(20) unsigned NOT NULL,
  `attachment_type` varchar(32) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `label` varchar(200) DEFAULT NULL,
  `display_order` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `logistics_vehicle_attachments_vehicle_id_foreign` (`vehicle_id`),
  CONSTRAINT `logistics_vehicle_attachments_vehicle_id_foreign` FOREIGN KEY (`vehicle_id`) REFERENCES `logistics_vehicles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `logistics_trip_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `request_number` varchar(40) NOT NULL,
  `requested_by_user_id` bigint(20) unsigned NOT NULL,
  `requesting_department_id` bigint(20) unsigned DEFAULT NULL,
  `vehicle_id` bigint(20) unsigned DEFAULT NULL,
  `driver_staff_id` bigint(20) unsigned DEFAULT NULL,
  `origin` varchar(500) NOT NULL,
  `destination` varchar(500) NOT NULL,
  `purpose` text NOT NULL,
  `estimated_minutes` int(10) unsigned DEFAULT NULL,
  `preferred_departure_at` datetime DEFAULT NULL,
  `status` varchar(40) NOT NULL DEFAULT 'pending_admin',
  `admin_reviewed_by_user_id` bigint(20) unsigned DEFAULT NULL,
  `admin_reviewed_at` timestamp NULL DEFAULT NULL,
  `admin_rejection_reason` text DEFAULT NULL,
  `driver_reviewed_by_user_id` bigint(20) unsigned DEFAULT NULL,
  `driver_reviewed_at` timestamp NULL DEFAULT NULL,
  `driver_rejection_reason` text DEFAULT NULL,
  `trip_started_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `completion_notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `logistics_trip_requests_request_number_unique` (`request_number`),
  KEY `logistics_trip_requests_requested_by_user_id_foreign` (`requested_by_user_id`),
  KEY `logistics_trip_requests_requesting_department_id_foreign` (`requesting_department_id`),
  KEY `logistics_trip_requests_vehicle_id_foreign` (`vehicle_id`),
  KEY `logistics_trip_requests_driver_staff_id_foreign` (`driver_staff_id`),
  KEY `logistics_trip_requests_admin_reviewed_by_user_id_foreign` (`admin_reviewed_by_user_id`),
  KEY `logistics_trip_requests_driver_reviewed_by_user_id_foreign` (`driver_reviewed_by_user_id`),
  CONSTRAINT `logistics_trip_requests_admin_reviewed_by_user_id_foreign` FOREIGN KEY (`admin_reviewed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `logistics_trip_requests_driver_reviewed_by_user_id_foreign` FOREIGN KEY (`driver_reviewed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `logistics_trip_requests_driver_staff_id_foreign` FOREIGN KEY (`driver_staff_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `logistics_trip_requests_requested_by_user_id_foreign` FOREIGN KEY (`requested_by_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `logistics_trip_requests_requesting_department_id_foreign` FOREIGN KEY (`requesting_department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `logistics_trip_requests_vehicle_id_foreign` FOREIGN KEY (`vehicle_id`) REFERENCES `logistics_vehicles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = @OLD_FOREIGN_KEY_CHECKS;
SET time_zone = '+03:00';
