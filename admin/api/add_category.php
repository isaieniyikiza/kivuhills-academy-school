<?php
session_start();
header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized request.']);
    exit();
}

include "../../db.php";

// Validate input
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['category_name'])) {
    $category_name = trim($_POST['category_name']);

    if (empty($category_name)) {
        echo json_encode(['success' => false, 'message' => 'Category name cannot be empty.']);
        exit();
    }

    try {
        // Prepare SQL Statement for inserting into class_categories table
        $stmt = $pdo->prepare("INSERT INTO `class_categories` (`category_name`, `created_at`) VALUES (:category_name, NOW())");
        $stmt->execute([':category_name' => $category_name]);

        echo json_encode(['success' => true, 'message' => 'Class category added successfully!']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Failed to add class category: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}