<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

function respond($status, array $payload)
{
    http_response_code($status);
    echo json_encode($payload);
    exit;
}

if (empty($_SESSION['admin_id'])) {
    respond(401, ['success' => false, 'message' => 'You must be signed in as an administrator.']);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(405, ['success' => false, 'message' => 'Use POST to reset a teacher password.']);
}

$csrfToken = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
$expectedToken = (string) ($_SESSION['teacher_password_reset_csrf'] ?? '');
if ($expectedToken === '' || !hash_equals($expectedToken, $csrfToken)) {
    respond(403, ['success' => false, 'message' => 'The security token is invalid. Refresh the page and try again.']);
}

$input = json_decode(file_get_contents('php://input'), true);
$input = is_array($input) ? $input : [];
$rawTeacherId = $input['teacher_id'] ?? null;
if (!is_scalar($rawTeacherId)) {
    respond(400, ['success' => false, 'message' => 'Select a valid teacher account.']);
}
$teacherId = filter_var($rawTeacherId, FILTER_VALIDATE_INT);
$newPassword = $input['password'] ?? null;
if (!$teacherId || $teacherId < 1) {
    respond(400, ['success' => false, 'message' => 'Select a valid teacher account.']);
}
if (!is_string($newPassword) || strlen($newPassword) < 8 || strlen($newPassword) > 72) {
    respond(400, ['success' => false, 'message' => 'The password must be 8–72 characters and no more than 72 bytes.']);
}

require_once __DIR__ . '/../../db.php';

try {
    $teacherStmt = $pdo->prepare('SELECT id FROM teachers WHERE id = ? LIMIT 1');
    $teacherStmt->execute([$teacherId]);
    if (!$teacherStmt->fetchColumn()) {
        respond(404, ['success' => false, 'message' => 'Teacher account not found.']);
    }

    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    if ($hashedPassword === false) {
        throw new RuntimeException('Password hashing failed.');
    }

    $updateStmt = $pdo->prepare('UPDATE teachers SET password = ? WHERE id = ?');
    $updateStmt->execute([$hashedPassword, $teacherId]);
    respond(200, ['success' => true, 'message' => 'Teacher password reset successfully.']);
} catch (PDOException $e) {
    error_log('Teacher password reset failed: ' . $e->getMessage());
    respond(500, ['success' => false, 'message' => 'Could not reset the teacher password. Please try again.']);
} catch (RuntimeException $e) {
    error_log('Teacher password reset failed: ' . $e->getMessage());
    respond(500, ['success' => false, 'message' => 'Could not securely reset the teacher password. Please try again.']);
}
