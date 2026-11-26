<?php

session_start();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['teacher_id'])) {
    http_response_code(401);

    echo json_encode([
        'success' => false,
        'message' => 'Teacher is not logged in.'
    ]);

    exit;
}

require_once '../../db.php';

$teacher_id = (int) $_SESSION['teacher_id'];

try {

    /*
     * Get the columns that actually exist
     * in marks_categories.
     */
    $columnStmt = $pdo->query(
        "SHOW COLUMNS FROM marks_categories"
    );

    $columns = [];

    while ($row = $columnStmt->fetch(PDO::FETCH_ASSOC)) {
        $columns[] = $row['Field'];
    }


    /*
     * CAT NAME
     */
    if (in_array('category_name', $columns)) {
        $categoryNameColumn = 'mc.category_name';
    } elseif (in_array('name', $columns)) {
        $categoryNameColumn = 'mc.name';
    } else {
        throw new Exception(
            'No CAT name column found in marks_categories.'
        );
    }


    /*
     * TOTAL MARKS
     */
    if (in_array('total_marks', $columns)) {
        $totalMarksColumn = 'mc.total_marks';
    } elseif (in_array('max_marks', $columns)) {
        $totalMarksColumn = 'mc.max_marks';
    } else {
        throw new Exception(
            'No total marks column found in marks_categories.'
        );
    }


    /*
     * BUILD OPTIONAL FIELDS
     */

    $classField = 'NULL';
    $subjectField = 'NULL';
    $teacherField = 'NULL';
    $yearField = 'NULL';
    $termField = 'NULL';
    $createdField = 'NULL';


    if (in_array('class_id', $columns)) {
        $classField = 'mc.class_id';
    }

    if (in_array('subject_id', $columns)) {
        $subjectField = 'mc.subject_id';
    }

    if (in_array('teacher_id', $columns)) {
        $teacherField = 'mc.teacher_id';
    }

    if (in_array('academic_year', $columns)) {
        $yearField = 'mc.academic_year';
    } elseif (in_array('year', $columns)) {
        $yearField = 'mc.year';
    }

    if (in_array('term', $columns)) {
        $termField = 'mc.term';
    } elseif (in_array('current_term', $columns)) {
        $termField = 'mc.current_term';
    }

    if (in_array('created_at', $columns)) {
        $createdField = 'mc.created_at';
    }


    /*
     * Check whether teacher_id exists.
     */

    if (!in_array('teacher_id', $columns)) {

        throw new Exception(
            'marks_categories does not contain teacher_id. ' .
            'The CAT creation API must save the teacher_id.'
        );

    }


    /*
     * Get class and subject names.
     */

    $sql = "
        SELECT

            mc.id,

            {$categoryNameColumn}
                AS category_name,

            {$totalMarksColumn}
                AS total_marks,

            {$classField}
                AS class_id,

            {$subjectField}
                AS subject_id,

            {$yearField}
                AS academic_year,

            {$termField}
                AS term,

            {$createdField}
                AS created_at,

            c.name
                AS class_name,

            s.name
                AS subject_name

        FROM marks_categories mc

        LEFT JOIN classes c
            ON c.id = mc.class_id

        LEFT JOIN subjects s
            ON s.id = mc.subject_id

        WHERE mc.teacher_id = ?

        ORDER BY
            mc.id DESC
    ";


    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        $teacher_id
    ]);


    $cats = $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );


    /*
     * Format data.
     */

    foreach ($cats as &$cat) {

        $cat['id'] =
            (int) $cat['id'];

        $cat['total_marks'] =
            (float) $cat['total_marks'];

        $cat['class_id'] =
            $cat['class_id'] !== null
                ? (int) $cat['class_id']
                : null;

        $cat['subject_id'] =
            $cat['subject_id'] !== null
                ? (int) $cat['subject_id']
                : null;

    }

    unset($cat);


    echo json_encode([
        'success' => true,

        'teacher_id' =>
            $teacher_id,

        'total' =>
            count($cats),

        'cats' =>
            $cats
    ]);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Database error.',
        'error' => $e->getMessage()
    ]);

} catch (Exception $e) {

    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}