<?php
// api/manage_students_api.php
session_start();

// Always return JSON
header('Content-Type: application/json; charset=utf-8');

// Security Check: Ensure admin is logged in
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access. Please log in.']);
    exit();
}

// Database Configuration - Fix the path
require_once __DIR__ . '/../../db.php';
// If above doesn't work, try: require_once "../db.php";

$method = $_SERVER['REQUEST_METHOD'];

// -------------------------------------------------------------
// GET REQUEST: Generate the next unused KHA student code
// -------------------------------------------------------------
if ($method === 'GET' && ($_GET['action'] ?? '') === 'generate_student_code') {
    try {
        $stmt = $pdo->query("SELECT student_code FROM students WHERE student_code LIKE 'KHA%'");
        $usedCodes = [];
        $highestNumber = 0;
        while ($existingCode = $stmt->fetchColumn()) {
            $existingCode = strtoupper(trim((string) $existingCode));
            $usedCodes[$existingCode] = true;
            if (preg_match('/^KHA(\d+)$/', $existingCode, $matches)) {
                $highestNumber = max($highestNumber, (int) $matches[1]);
            }
        }

        do {
            $highestNumber++;
            $studentCode = 'KHA' . str_pad((string) $highestNumber, 3, '0', STR_PAD_LEFT);
        } while (isset($usedCodes[$studentCode]));

        echo json_encode(['success' => true, 'student_code' => $studentCode]);
    } catch (PDOException $e) {
        error_log('Student code generation failed: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Could not generate a student code. Please try again.']);
    }
    exit();
}

// -------------------------------------------------------------
// GET REQUEST: Fetch all registered students with classes
// -------------------------------------------------------------
if ($method === 'GET') {
    try {
        // Fetch students with class information
        $stmt = $pdo->prepare("
            SELECT s.id, s.student_name, s.dob, s.father_name, s.mother_name, 
                   s.gender, s.parent_phone, s.photo, s.created_at,
                   s.student_code, s.username,
                   c.class_name, c.id as class_id
            FROM students s 
            LEFT JOIN classes c ON s.class_id = c.id 
            ORDER BY s.id DESC
        ");
        $stmt->execute();
        $students = $stmt->fetchAll();

        // Fetch all classes for dropdown
        $classStmt = $pdo->prepare("SELECT id, class_name FROM classes ORDER BY class_name");
        $classStmt->execute();
        $classes = $classStmt->fetchAll();

        echo json_encode([
            'success' => true, 
            'data' => $students,
            'classes' => $classes
        ]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Failed to retrieve students: ' . $e->getMessage()]);
    }
    exit();
}

// -------------------------------------------------------------
// POST REQUEST: Add new student with photo upload
// -------------------------------------------------------------
if ($method === 'POST') {
    try {
        $student_name = trim($_POST['student_name'] ?? '');
        $dob          = trim($_POST['dob'] ?? '');
        $father_name  = trim($_POST['father_name'] ?? null);
        $mother_name  = trim($_POST['mother_name'] ?? null);
        $class_id     = filter_var($_POST['class_id'] ?? null, FILTER_VALIDATE_INT);
        $gender       = trim($_POST['gender'] ?? '');
        $parent_phone = trim($_POST['parent_phone'] ?? '');
        $student_code = trim($_POST['student_code'] ?? '');
        $username     = trim($_POST['username'] ?? '');

        // Input Validation
        if (empty($student_name)) {
            echo json_encode(['success' => false, 'message' => 'Student name is required.']);
            exit();
        }
        if (empty($dob)) {
            echo json_encode(['success' => false, 'message' => 'Date of birth is required.']);
            exit();
        }
        if (!$class_id) {
            echo json_encode(['success' => false, 'message' => 'Please select a class.']);
            exit();
        }
        if (empty($gender)) {
            echo json_encode(['success' => false, 'message' => 'Gender is required.']);
            exit();
        }
        if (empty($parent_phone)) {
            echo json_encode(['success' => false, 'message' => 'Parent phone is required.']);
            exit();
        }
        if (empty($student_code)) {
            echo json_encode(['success' => false, 'message' => 'Student code is required.']);
            exit();
        }
        if (!preg_match('/^KHA\d+$/i', $student_code)) {
            echo json_encode(['success' => false, 'message' => 'Student code must use the KHA format. Generate a new code and try again.']);
            exit();
        }
        if (empty($username)) {
            echo json_encode(['success' => false, 'message' => 'Username is required.']);
            exit();
        }

        // Check if username already exists
        $checkStmt = $pdo->prepare("SELECT id FROM students WHERE username = :username");
        $checkStmt->execute([':username' => $username]);
        if ($checkStmt->rowCount() > 0) {
            echo json_encode(['success' => false, 'message' => 'Username already exists. Please choose a different username.']);
            exit();
        }

        // Check if student_code already exists
        $checkStmt = $pdo->prepare("SELECT id FROM students WHERE student_code = :student_code");
        $checkStmt->execute([':student_code' => $student_code]);
        if ($checkStmt->rowCount() > 0) {
            echo json_encode(['success' => false, 'message' => 'Student code already exists. Please try again.']);
            exit();
        }

        // Default photo path
        $photoPath = 'uploads/students/default.png';

        // Handle Base64 image from cropper
        if (!empty($_POST['photo_base64'])) {
            $base64Image = $_POST['photo_base64'];
            $image_parts = explode(";base64,", $base64Image);
            
            if (count($image_parts) === 2) {
                $image_type_aux = explode("image/", $image_parts[0]);
                if (isset($image_type_aux[1])) {
                    $image_type = $image_type_aux[1];
                    $image_base64 = base64_decode($image_parts[1]);
                    
                    $uploadDirectory = __DIR__ . '/../uploads/students/';
                    
                    // Create target folder if missing
                    if (!is_dir($uploadDirectory)) {
                        mkdir($uploadDirectory, 0755, true);
                    }
                    
                    $newFileName = 'student_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $image_type;
                    $destination = $uploadDirectory . $newFileName;
                    
                    if (file_put_contents($destination, $image_base64)) {
                        $photoPath = 'uploads/students/' . $newFileName;
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to save cropped image.']);
                        exit();
                    }
                }
            }
        } 
        // Handle regular file upload
        elseif (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['photo']['tmp_name'];
            $fileName    = $_FILES['photo']['name'];
            $fileExt     = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];

            if (in_array($fileExt, $allowedExts)) {
                $uploadDirectory = __DIR__ . '/../uploads/students/';
                
                if (!is_dir($uploadDirectory)) {
                    mkdir($uploadDirectory, 0755, true);
                }
                
                $newFileName = 'student_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $fileExt;
                $destination = $uploadDirectory . $newFileName;
                
                if (move_uploaded_file($fileTmpPath, $destination)) {
                    $photoPath = 'uploads/students/' . $newFileName;
                } else {
                    echo json_encode(['success' => false, 'message' => 'Failed to save uploaded image.']);
                    exit();
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid file format. Allowed: JPG, PNG, WEBP.']);
                exit();
            }
        }

        // Insert into DB using PDO Prepared Statement
        $sql = "INSERT INTO students (
                    student_name, dob, father_name, mother_name, class_id, 
                    gender, parent_phone, photo, student_code, username
                ) VALUES (
                    :student_name, :dob, :father_name, :mother_name, :class_id, 
                    :gender, :parent_phone, :photo, :student_code, :username
                )";

        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([
            ':student_name' => $student_name,
            ':dob'          => $dob,
            ':father_name'  => $father_name ?: null,
            ':mother_name'  => $mother_name ?: null,
            ':class_id'     => $class_id,
            ':gender'       => $gender,
            ':parent_phone' => $parent_phone,
            ':photo'        => $photoPath,
            ':student_code' => $student_code,
            ':username'     => $username
        ]);

        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Student registered successfully!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to save student record.']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit();
}

// -------------------------------------------------------------
// DELETE REQUEST: Delete a student
// -------------------------------------------------------------
if ($method === 'DELETE') {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        $id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);

        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'Invalid student ID.']);
            exit();
        }

        // Get student photo path before deletion
        $stmt = $pdo->prepare("SELECT photo FROM students WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $student = $stmt->fetch();

        // Delete student record
        $stmt = $pdo->prepare("DELETE FROM students WHERE id = :id");
        $stmt->execute([':id' => $id]);

        // Delete photo file if not default
        if ($student && $student['photo'] !== 'uploads/students/default.png') {
            $photoPath = __DIR__ . '/../' . $student['photo'];
            if (file_exists($photoPath)) {
                unlink($photoPath);
            }
        }

        echo json_encode(['success' => true, 'message' => 'Student deleted successfully.']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit();
}
?>