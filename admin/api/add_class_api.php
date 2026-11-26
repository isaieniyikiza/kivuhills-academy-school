<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

require_once "../../db.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $class_name  = trim($_POST['class_name'] ?? '');
    $category_id = trim($_POST['category_id'] ?? '');

    if (empty($class_name) || empty($category_id)) {
        echo json_encode(['success' => false, 'message' => 'Please provide class name and category.']);
        exit();
    }

    try {
        $sql = "INSERT INTO `classes` (`class_name`, `category_id`, `created_at`) VALUES (:class_name, :category_id, NOW())";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':class_name'  => $class_name,
            ':category_id' => $category_id
        ]);

        echo json_encode(['success' => true, 'message' => 'Class added successfully!']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}