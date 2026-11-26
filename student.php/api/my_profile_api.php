<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once "../../db.php";

if (!isset($_SESSION['student_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Student is not logged in.'
    ]);
    exit;
}

$studentId = (int)$_SESSION['student_id'];

try {

    /*
    =========================================================
    GET LOGGED-IN STUDENT
    =========================================================
    */

    $stmt = $pdo->prepare("
        SELECT
            id,
            student_name,
            username,
            student_code,
            photo,
            class_id
        FROM students
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([$studentId]);

    $student = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$student) {

        echo json_encode([
            'success' => false,
            'message' => 'Student account was not found.'
        ]);

        exit;
    }


    /*
    =========================================================
    PROFILE IMAGE
    =========================================================
    */

    $photo = trim($student['photo'] ?? '');

    if ($photo !== '') {

        /*
        Remove ../ and duplicated admin/uploads parts
        */

        $photo = str_replace(
            ['../', 'admin/'],
            '',
            $photo
        );

        $photo = ltrim($photo, '/');


        /*
        Final website path
        */

        $profileImage =
            '/nyacyina/admin/' . $photo;

    } else {

        /*
        No image in database
        */

        $profileImage =
            'https://ui-avatars.com/api/?name=' .
            urlencode($student['student_name']) .
            '&background=2563eb&color=ffffff&size=200';
    }


    /*
    =========================================================
    RESPONSE
    =========================================================
    */

    echo json_encode([

        'success' => true,

        'student' => [

            'id' =>
                (int)$student['id'],

            'name' =>
                $student['student_name'],

            'username' =>
                $student['username'],

            'student_code' =>
                $student['student_code'],

            'class_id' =>
                $student['class_id'],

            'photo' =>
                $profileImage
        ]

    ], JSON_UNESCAPED_SLASHES);


} catch (PDOException $e) {

    echo json_encode([

        'success' => false,

        'message' => 'Database error.',

        'error' => $e->getMessage()

    ]);

}
?>