<?php

if (!defined('DISCIPLINE_STARTING_MARKS')) {
    define('DISCIPLINE_STARTING_MARKS', 40);
}

function ensureStudentDisciplineTables(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS student_discipline_actions (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            student_id INT UNSIGNED NOT NULL,
            class_id INT UNSIGNED NOT NULL,
            teacher_id INT UNSIGNED NOT NULL,
            deducted_marks INT UNSIGNED NOT NULL,
            balance_before INT UNSIGNED NOT NULL,
            balance_after INT UNSIGNED NOT NULL,
            notes VARCHAR(500) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_discipline_actions_student (student_id, id),
            INDEX idx_discipline_actions_class (class_id, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS student_discipline_action_rules (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            action_id BIGINT UNSIGNED NOT NULL,
            rule_id INT NULL,
            category_name VARCHAR(255) NOT NULL,
            rule_name VARCHAR(255) NOT NULL,
            deduction_marks INT UNSIGNED NOT NULL,
            INDEX idx_discipline_action_rules_action (action_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

