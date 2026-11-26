<?php
// api/verify_password.php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in.']);
    exit;
}

$inputPassword = trim($_POST['password'] ?? '');
if (empty($inputPassword)) {
    echo json_encode(['success' => false, 'message' => 'Password is required.']);
    exit;
}

// Include db.php from parent folder
require_once __DIR__ . '/../db.php';

$adminId = (int)$_SESSION['admin_id'];
$stmt = $pdo->prepare("SELECT password FROM admins WHERE id = ?");
$stmt->execute([$adminId]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$admin) {
    echo json_encode(['success' => false, 'message' => 'Admin not found.']);
    exit;
}

if (password_verify($inputPassword, $admin['password'])) {
    echo json_encode(['success' => true, 'message' => 'Password verified.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid password.']);
}
?>