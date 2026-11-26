<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized'
    ]);
    exit();
}

require_once "../../db.php";

try {

    // Make sure db.php created the PDO connection
    if (!isset($pdo) || !($pdo instanceof PDO)) {
        throw new Exception("Database connection was not found in db.php");
    }

    // Total students
    $stmt = $pdo->query("SELECT COUNT(*) FROM students");
    $totalStudents = (int)$stmt->fetchColumn();

    // Total classes
    $stmt = $pdo->query("SELECT COUNT(*) FROM classes");
    $totalClasses = (int)$stmt->fetchColumn();

    // Total categories
    $stmt = $pdo->query("SELECT COUNT(*) FROM class_categories");
    $totalCategories = (int)$stmt->fetchColumn();

    echo json_encode([
        'success' => true,
        'data' => [
            'total_students' => $totalStudents,
            'total_classes' => $totalClasses,
            'total_categories' => $totalCategories
        ]
    ]);

} catch (PDOException $e) {

    echo json_encode([
        'success' => false,
        'message' => 'Database error',
        'error' => $e->getMessage()
    ]);

} catch (Exception $e) {

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>