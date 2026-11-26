<?php
header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}


require_once __DIR__ . '/../../db.php';



    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $rawPassword = $_POST['password'] ?? '';

    if (empty($fullName) || empty($username) || empty($rawPassword)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
        exit();
    }

    // Check if username already exists
    $checkStmt = $pdo->prepare("SELECT id FROM teachers WHERE username = ?");
    $checkStmt->execute([$username]);
    if ($checkStmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Username already taken.']);
        exit();
    }

    // Default Avatar
    $imagePath = 'uploads/teacher_profile/default.png';

    // Handle Profile Image Upload
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['profile_image']['tmp_name'];
        $fileName = $_FILES['profile_image']['name'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array($fileExtension, $allowedExtensions)) {
            // Upload folder setup
            $uploadDir = '../uploads/teacher_profile/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $newFileName = md5(time() . $username) . '.' . $fileExtension;
            $destPath = $uploadDir . $newFileName;

            if (move_uploaded_file($fileTmpPath, $destPath)) {
                $imagePath = 'uploads/teacher_profile/' . $newFileName;
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid image format. Allowed: JPG, JPEG, PNG, WEBP.']);
            exit();
        }
    }

    // Secure Password Hashing
    $hashedPassword = password_hash($rawPassword, PASSWORD_DEFAULT);

    // Insert Teacher Record
    $insertStmt = $pdo->prepare("INSERT INTO teachers (full_name, username, password, profile_image) VALUES (?, ?, ?, ?)");
    $insertStmt->execute([$fullName, $username, $hashedPassword, $imagePath]);

    echo json_encode([
        'success' => true,
        'message' => 'Teacher account created successfully!'
    ]);


?>