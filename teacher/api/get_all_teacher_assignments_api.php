<?php

header('Content-Type: application/json; charset=utf-8');
session_start();

/*
|--------------------------------------------------------------------------
| SECURITY CHECK
|--------------------------------------------------------------------------
*/
if (!isset($_SESSION['admin_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access'
    ]);
    exit();
}

/*
|--------------------------------------------------------------------------
| DATABASE
|--------------------------------------------------------------------------
*/
require_once "../../db.php";

try {

    /*
    |--------------------------------------------------------------------------
    | GET ALL ACTIVE TEACHER ASSIGNMENTS
    |--------------------------------------------------------------------------
    |
    | subject_teacher_assignments:
    |   sta.id
    |   sta.teacher_id
    |   sta.subject_id
    |   sta.assigned_by
    |   sta.assigned_at
    |   sta.is_active
    |
    | teachers:
    |   t.id
    |   t.full_name
    |   t.username
    |   t.profile_image
    |
    | subjects:
    |   s.id
    |   s.subject_name
    |
    | admins:
    |   a.id
    |   a.username
    |
    */

    $stmt = $pdo->prepare("
        SELECT
            sta.id AS assignment_id,

            /* Teacher information */
            t.id AS teacher_id,
            t.full_name AS teacher_name,
            t.username AS teacher_username,
            t.profile_image AS teacher_photo,

            /* Subject information */
            s.id AS subject_id,
            s.subject_name,

            /* Assignment information */
            sta.is_active,
            sta.assigned_at,

            /* Admin who assigned */
            a.id AS assigned_by_admin_id,
            a.username AS assigned_by_admin,

            DATE_FORMAT(
                sta.assigned_at,
                '%b %d, %Y %H:%i'
            ) AS formatted_assigned_at

        FROM subject_teacher_assignments sta

        INNER JOIN teachers t
            ON sta.teacher_id = t.id

        INNER JOIN subjects s
            ON sta.subject_id = s.id

        LEFT JOIN admins a
            ON sta.assigned_by = a.id

        WHERE sta.is_active = 1

        ORDER BY sta.assigned_at DESC
    ");

    $stmt->execute();

    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    /*
    |--------------------------------------------------------------------------
    | SUCCESS RESPONSE
    |--------------------------------------------------------------------------
    */

    echo json_encode([
        'success' => true,
        'count' => count($assignments),
        'data' => $assignments
    ]);

} catch (PDOException $e) {

    /*
    |--------------------------------------------------------------------------
    | DATABASE ERROR
    |--------------------------------------------------------------------------
    */

    echo json_encode([
        'success' => false,
        'message' => 'Database error',
        'error' => $e->getMessage()
    ]);

} catch (Exception $e) {

    /*
    |--------------------------------------------------------------------------
    | GENERAL ERROR
    |--------------------------------------------------------------------------
    */

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>