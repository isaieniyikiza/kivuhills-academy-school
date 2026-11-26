CREATE TABLE IF NOT EXISTS `student_leadership_roles` (
    `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
    `student_id` int(10) unsigned NOT NULL,
    `class_id` int(10) unsigned NOT NULL,
    `role_code` enum('head_boy','head_girl','class_captain','prefect') NOT NULL,
    `academic_year` varchar(20) NOT NULL,
    `scope_key` varchar(120) NOT NULL,
    `assigned_by` int(10) unsigned NOT NULL,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_student_leadership_scope` (`scope_key`),
    KEY `idx_student_leadership_student_year` (`student_id`, `academic_year`),
    KEY `idx_student_leadership_class_year` (`class_id`, `academic_year`),
    CONSTRAINT `fk_student_leadership_student`
        FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
