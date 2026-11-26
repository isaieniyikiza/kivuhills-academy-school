<?php
header('Content-Type: application/json');
session_start();

require_once __DIR__ . '/../../db.php';


$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';


if (empty($username) || empty($password)) {

    echo json_encode([
        "success" => false,
        "message" => "Please enter username and password"
    ]);

    exit();
}


// Find teacher account
$stmt = $pdo->prepare("SELECT * FROM teachers WHERE username = ?");
$stmt->execute([$username]);

$teacher = $stmt->fetch(PDO::FETCH_ASSOC);



if (!$teacher) {

    echo json_encode([
        "success" => false,
        "message" => "Teacher account not found"
    ]);

    exit();

}


// Verify password
if (!password_verify($password, $teacher['password'])) {

    echo json_encode([
        "success" => false,
        "message" => "Incorrect password"
    ]);

    exit();

}


// Create teacher session

$_SESSION['teacher_id'] = $teacher['id'];
$_SESSION['teacher_name'] = $teacher['full_name'];
$_SESSION['teacher_username'] = $teacher['username'];
$_SESSION['teacher_image'] = $teacher['profile_image'];



echo json_encode([

    "success" => true,
    "message" => "Login successful",
    "redirect" => "/nyacyina/teacher/teacher_dashboard.php"

]);


?>