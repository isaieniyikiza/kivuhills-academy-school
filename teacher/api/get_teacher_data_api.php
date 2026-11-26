<?php
header('Content-Type: application/json; charset=utf-8');
session_start();

if (empty($_SESSION['teacher_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access. Please login first.',
        'code' => 'UNAUTHORIZED'
    ]);
    exit;
}

require_once __DIR__ . '/../../db.php';

$teacherId = (int) $_SESSION['teacher_id'];

try {
    $teacherStmt = $pdo->prepare("
        SELECT id, full_name, username, profile_image
        FROM teachers
        WHERE id = ?
        LIMIT 1
    ");
    $teacherStmt->execute([$teacherId]);
    $teacher = $teacherStmt->fetch();

    if (!$teacher) {
        echo json_encode([
            'success' => false,
            'message' => 'Logged-in teacher account was not found.',
            'code' => 'TEACHER_NOT_FOUND'
        ]);
        exit;
    }

    $subjectStmt = $pdo->prepare("
        SELECT
            s.id,
            s.subject_name,
            s.subject_code,
            sta.assigned_at
        FROM subject_teacher_assignments sta
        INNER JOIN subjects s ON s.id = sta.subject_id
        WHERE sta.teacher_id = ?
          AND sta.is_active = 1
        ORDER BY s.subject_name ASC
    ");
    $subjectStmt->execute([$teacherId]);
    $subjects = $subjectStmt->fetchAll();

    $possibleCsvFiles = [
        __DIR__ . '/../../admin/nyacyina/setting/teacher_class_assignments.csv',
        __DIR__ . '/../../admin/setting/teacher_class_assignments.csv',
        __DIR__ . '/../../../admin/nyacyina/setting/teacher_class_assignments.csv',
        __DIR__ . '/../../../admin/setting/teacher_class_assignments.csv'
    ];

    $classesById = [];
    foreach ($possibleCsvFiles as $csvFile) {
        if (!is_file($csvFile)) {
            continue;
        }

        $handle = fopen($csvFile, 'r');
        if ($handle === false) {
            throw new RuntimeException('Unable to open the teacher class assignment file.');
        }

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 5 || strtolower(trim($row[0] ?? '')) === 'id') {
                continue;
            }

            $assignedTeacherId = (int) trim($row[1] ?? '');
            $classId = trim($row[3] ?? '');
            $className = trim($row[4] ?? '');

            if ($assignedTeacherId !== $teacherId || !ctype_digit($classId) || $className === '') {
                continue;
            }

            if (!isset($classesById[$classId])) {
                $classesById[$classId] = [
                    'id' => $classId,
                    'class_id' => $classId,
                    'class_name' => $className,
                    'assignment_id' => trim($row[0] ?? ''),
                    'teacher_id' => $assignedTeacherId,
                    'teacher_name' => trim($row[2] ?? ''),
                    'assigned_at' => trim($row[5] ?? '')
                ];
            }
        }

        fclose($handle);
        break;
    }

    $classes = array_values($classesById);
    usort($classes, function ($a, $b) {
        return strcasecmp($a['class_name'], $b['class_name']);
    });

    $classIds = array_map('intval', array_keys($classesById));
    $totalStudents = 0;
    if ($classIds) {
        $placeholders = implode(',', array_fill(0, count($classIds), '?'));
        $studentStmt = $pdo->prepare("
            SELECT COUNT(DISTINCT id)
            FROM students
            WHERE class_id IN ($placeholders)
        ");
        $studentStmt->execute($classIds);
        $totalStudents = (int) $studentStmt->fetchColumn();
    }

    echo json_encode([
        'success' => true,
        'teacher' => [
            'id' => $teacher['id'],
            'full_name' => $teacher['full_name'],
            'username' => $teacher['username'],
            'profile_image' => $teacher['profile_image'] ?? ''
        ],
        'subjects' => $subjects,
        'classes' => $classes,
        'total_subjects' => count($subjects),
        'total_classes' => count($classes),
        'total_students' => $totalStudents
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Unable to load teacher dashboard data.',
        'error' => $e->getMessage(),
        'code' => 'DASHBOARD_DATA_ERROR'
    ]);
}
