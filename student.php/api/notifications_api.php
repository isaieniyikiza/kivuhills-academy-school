<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once "../../db.php";

/*
=========================================================
CHECK LOGIN
=========================================================
*/

if (!isset($_SESSION['student_id']) || empty($_SESSION['student_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Student is not logged in.'
    ], JSON_UNESCAPED_SLASHES);
    exit;
}

$studentId = (int)$_SESSION['student_id'];

try {

    /*
    =====================================================
    VERIFY THE LOGGED-IN STUDENT
    =====================================================
    */

    $studentStmt = $pdo->prepare("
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

    $studentStmt->execute([$studentId]);

    $student = $studentStmt->fetch(PDO::FETCH_ASSOC);

    if (!$student) {
        echo json_encode([
            'success' => false,
            'message' => 'Logged-in student was not found.'
        ], JSON_UNESCAPED_SLASHES);
        exit;
    }


    /*
    =====================================================
    GET ONLY THIS STUDENT'S NOTIFICATIONS
    =====================================================

    VERY IMPORTANT:

    user_id MUST equal the logged-in student's ID.

    For example:
    Logged-in student = 1

    Then this becomes:

    WHERE user_id = 1
    AND user_type = 'student'
    =====================================================
    */

    $notificationStmt = $pdo->prepare("
        SELECT
            id,
            user_id,
            user_type,
            sender_id,
            sender_type,
            transaction_id,
            title,
            message,
            is_read,
            created_at
        FROM notifications
        WHERE user_id = ?
          AND user_type = 'student'
        ORDER BY created_at DESC, id DESC
    ");

    $notificationStmt->execute([$studentId]);

    $notifications = $notificationStmt->fetchAll(PDO::FETCH_ASSOC);


    /*
    =====================================================
    UNREAD COUNT
    =====================================================
    */

    $unreadStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM notifications
        WHERE user_id = ?
          AND user_type = 'student'
          AND is_read = 0
    ");

    $unreadStmt->execute([$studentId]);

    $unreadCount = (int)$unreadStmt->fetchColumn();


    /*
    =====================================================
    FORMAT NOTIFICATIONS
    =====================================================
    */

    $notificationList = [];

    foreach ($notifications as $notification) {

        $notificationList[] = [

            'id' =>
                (int)$notification['id'],

            'user_id' =>
                (int)$notification['user_id'],

            'user_type' =>
                $notification['user_type'],

            'title' =>
                $notification['title'],

            'message' =>
                $notification['message'],

            'is_read' =>
                (int)$notification['is_read'],

            'created_at' =>
                $notification['created_at'],

            'transaction_id' =>
                $notification['transaction_id'] !== null
                    ? (int)$notification['transaction_id']
                    : null,

            'sender' => [

                'id' =>
                    $notification['sender_id'] !== null
                        ? (int)$notification['sender_id']
                        : 0,

                'name' =>
                    !empty($notification['sender_type'])
                        ? $notification['sender_type']
                        : 'System',

                'type' =>
                    !empty($notification['sender_type'])
                        ? $notification['sender_type']
                        : 'System',

                'photo' => ''
            ]
        ];
    }


    /*
    =====================================================
    FINAL RESPONSE
    =====================================================
    */

    echo json_encode([

        'success' => true,

        /*
        This proves which student the API used.
        */

        'student' => [

            'id' =>
                (int)$student['id'],

            'name' =>
                $student['student_name'],

            'username' =>
                $student['username'],

            'student_code' =>
                $student['student_code']
        ],

        'unread_count' =>
            $unreadCount,

        'total_count' =>
            count($notificationList),

        'notifications' =>
            $notificationList

    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {

    echo json_encode([

        'success' => false,

        'message' =>
            'Database error.',

        'error' =>
            $e->getMessage()

    ], JSON_UNESCAPED_SLASHES);
}
?>