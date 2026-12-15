-- QA Course Evaluations schema for MySQL / MariaDB production databases.
-- Schema only: this script inserts no seed or sample data.
-- Run against the application database after the application code is deployed.

CREATE TABLE IF NOT EXISTS `qa_evaluation_forms` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'draft',
  `semester_id` BIGINT UNSIGNED NULL,
  `created_by_user_id` BIGINT UNSIGNED NULL,
  `published_by_user_id` BIGINT UNSIGNED NULL,
  `publisher_name` VARCHAR(200) NULL,
  `published_at` TIMESTAMP NULL,
  `opens_at` DATETIME NULL,
  `closes_at` DATETIME NULL,
  `is_anonymous` TINYINT(1) NOT NULL DEFAULT 1,
  `allow_multiple_submissions` TINYINT(1) NOT NULL DEFAULT 0,
  `settings` JSON NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  KEY `qa_evaluation_forms_semester_id_index` (`semester_id`),
  KEY `qa_evaluation_forms_status_semester_id_index` (`status`, `semester_id`),
  CONSTRAINT `qa_evaluation_forms_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE SET NULL,
  CONSTRAINT `qa_evaluation_forms_created_by_user_id_foreign` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `qa_evaluation_forms_published_by_user_id_foreign` FOREIGN KEY (`published_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A form can target multiple study semesters. Copy current targets for existing forms.
CREATE TABLE IF NOT EXISTS `qa_evaluation_form_semesters` (
  `form_id` BIGINT UNSIGNED NOT NULL,
  `semester_id` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`form_id`, `semester_id`),
  KEY `qa_eval_form_semester_semester_index` (`semester_id`),
  CONSTRAINT `qa_eval_form_semester_form_foreign` FOREIGN KEY (`form_id`) REFERENCES `qa_evaluation_forms` (`id`) ON DELETE CASCADE,
  CONSTRAINT `qa_eval_form_semester_semester_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `qa_evaluation_form_semesters` (`form_id`, `semester_id`)
SELECT `id`, `semester_id` FROM `qa_evaluation_forms` WHERE `semester_id` IS NOT NULL;

CREATE TABLE IF NOT EXISTS `qa_evaluation_sections` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `form_id` BIGINT UNSIGNED NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT NULL,
  `sort_order` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `is_required` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  KEY `qa_evaluation_sections_form_id_sort_order_index` (`form_id`, `sort_order`),
  CONSTRAINT `qa_evaluation_sections_form_id_foreign` FOREIGN KEY (`form_id`) REFERENCES `qa_evaluation_forms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `qa_evaluation_questions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `section_id` BIGINT UNSIGNED NOT NULL,
  `type` VARCHAR(50) NOT NULL,
  `question_text` TEXT NOT NULL,
  `help_text` TEXT NULL,
  `options` JSON NULL,
  `validation` JSON NULL,
  `sort_order` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `is_required` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  KEY `qa_evaluation_questions_section_id_sort_order_index` (`section_id`, `sort_order`),
  CONSTRAINT `qa_evaluation_questions_section_id_foreign` FOREIGN KEY (`section_id`) REFERENCES `qa_evaluation_sections` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `qa_evaluation_assignments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `form_id` BIGINT UNSIGNED NOT NULL,
  `unit_id` BIGINT UNSIGNED NOT NULL,
  `staff_id` BIGINT UNSIGNED NULL,
  `semester_id` BIGINT UNSIGNED NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `qa_eval_assignment_unique` (`form_id`, `unit_id`, `staff_id`, `semester_id`),
  KEY `qa_evaluation_assignments_unit_id_semester_id_is_active_index` (`unit_id`, `semester_id`, `is_active`),
  CONSTRAINT `qa_evaluation_assignments_form_id_foreign` FOREIGN KEY (`form_id`) REFERENCES `qa_evaluation_forms` (`id`) ON DELETE CASCADE,
  CONSTRAINT `qa_evaluation_assignments_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON DELETE CASCADE,
  CONSTRAINT `qa_evaluation_assignments_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `qa_evaluation_assignments_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `qa_evaluation_submissions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `form_id` BIGINT UNSIGNED NOT NULL,
  `assignment_id` BIGINT UNSIGNED NOT NULL,
  `student_id` BIGINT UNSIGNED NOT NULL,
  `unit_id` BIGINT UNSIGNED NOT NULL,
  `semester_id` BIGINT UNSIGNED NULL,
  `staff_id` BIGINT UNSIGNED NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'in_progress',
  `responses` JSON NULL,
  `computed_scores` JSON NULL,
  `overall_rating` DECIMAL(4,2) NULL,
  `started_at` TIMESTAMP NULL,
  `submitted_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `qa_eval_submission_unique` (`assignment_id`, `student_id`),
  KEY `qa_evaluation_submissions_form_id_student_id_index` (`form_id`, `student_id`),
  KEY `qa_evaluation_submissions_unit_id_semester_id_index` (`unit_id`, `semester_id`),
  CONSTRAINT `qa_evaluation_submissions_form_id_foreign` FOREIGN KEY (`form_id`) REFERENCES `qa_evaluation_forms` (`id`) ON DELETE CASCADE,
  CONSTRAINT `qa_evaluation_submissions_assignment_id_foreign` FOREIGN KEY (`assignment_id`) REFERENCES `qa_evaluation_assignments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `qa_evaluation_submissions_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `qa_evaluation_submissions_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON DELETE CASCADE,
  CONSTRAINT `qa_evaluation_submissions_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE SET NULL,
  CONSTRAINT `qa_evaluation_submissions_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `qa_evaluation_question_responses` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `submission_id` BIGINT UNSIGNED NOT NULL,
  `question_id` BIGINT UNSIGNED NOT NULL,
  `answer_text` TEXT NULL,
  `answer_value` JSON NULL,
  `score` DECIMAL(6,2) NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `qa_eval_question_response_unique` (`submission_id`, `question_id`),
  CONSTRAINT `qa_evaluation_question_responses_submission_id_foreign` FOREIGN KEY (`submission_id`) REFERENCES `qa_evaluation_submissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `qa_evaluation_question_responses_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `qa_evaluation_questions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `qa_evaluation_reports` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `form_id` BIGINT UNSIGNED NOT NULL,
  `unit_id` BIGINT UNSIGNED NULL,
  `staff_id` BIGINT UNSIGNED NULL,
  `semester_id` BIGINT UNSIGNED NOT NULL,
  `report_type` VARCHAR(50) NOT NULL,
  `report_data` JSON NULL,
  `charts_data` JSON NULL,
  `generated_by_user_id` BIGINT UNSIGNED NULL,
  `generated_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  KEY `qa_evaluation_reports_form_id_report_type_semester_id_index` (`form_id`, `report_type`, `semester_id`),
  CONSTRAINT `qa_evaluation_reports_form_id_foreign` FOREIGN KEY (`form_id`) REFERENCES `qa_evaluation_forms` (`id`) ON DELETE CASCADE,
  CONSTRAINT `qa_evaluation_reports_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON DELETE SET NULL,
  CONSTRAINT `qa_evaluation_reports_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `qa_evaluation_reports_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE,
  CONSTRAINT `qa_evaluation_reports_generated_by_user_id_foreign` FOREIGN KEY (`generated_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Upgrade an older evaluation install where submissions existed before semester_id was added.
SET @qa_eval_has_semester := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'qa_evaluation_submissions' AND COLUMN_NAME = 'semester_id'
);
SET @qa_eval_sql := IF(@qa_eval_has_semester = 0,
  'ALTER TABLE `qa_evaluation_submissions` ADD COLUMN `semester_id` BIGINT UNSIGNED NULL AFTER `unit_id`, ADD CONSTRAINT `qa_eval_submissions_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE SET NULL',
  'SELECT 1'
);
PREPARE qa_eval_stmt FROM @qa_eval_sql;
EXECUTE qa_eval_stmt;
DEALLOCATE PREPARE qa_eval_stmt;

SET @qa_eval_has_unit_semester_index := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'qa_evaluation_submissions'
    AND INDEX_NAME IN ('qa_evaluation_submissions_unit_id_semester_id_index', 'qa_eval_submissions_unit_semester_index')
);
SET @qa_eval_sql := IF(@qa_eval_has_unit_semester_index = 0,
  'CREATE INDEX `qa_eval_submissions_unit_semester_index` ON `qa_evaluation_submissions` (`unit_id`, `semester_id`)',
  'SELECT 1'
);
PREPARE qa_eval_stmt FROM @qa_eval_sql;
EXECUTE qa_eval_stmt;
DEALLOCATE PREPARE qa_eval_stmt;
