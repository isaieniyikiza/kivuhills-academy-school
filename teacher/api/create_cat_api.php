<?php
/**
 * create_cat_api.php
 *
 * Creates a new CAT in marks_categories.
 *
 * POST JSON:
 * {
 *   "category_name": "CAT 1",
 *   "total_marks": 30,
 *   "class_id": 2,
 *   "subject_id": 5,
 *   "academic_year": "2026",
 *   "term": "Term 3"
 * }
 */

session_start();

header('Content-Type: application/json; charset=utf-8');

require_once '../../db.php';

try {

    /* =========================================================
       1. CHECK TEACHER LOGIN
       ========================================================= */

    if (!isset($_SESSION['teacher_id'])) {
        http_response_code(401);

        echo json_encode([
            'success' => false,
            'message' => 'Teacher is not logged in.'
        ]);
        exit;
    }

    $teacher_id = (int) $_SESSION['teacher_id'];

    /* =========================================================
       2. GET INPUT
       ========================================================= */

    $input = json_decode(file_get_contents('php://input'), true);

    if (!is_array($input)) {
        $input = $_POST;
    }

    $category_name = trim($input['category_name'] ?? '');
    $total_marks   = $input['total_marks'] ?? '';
    $class_id      = (int) ($input['class_id'] ?? 0);
    $subject_id    = (int) ($input['subject_id'] ?? 0);

    /* =========================================================
       3. GET CURRENT YEAR
       ========================================================= */

    $academic_year = '2026';

    $year_file = dirname(__DIR__, 2) . '/cureent_year.txt';

    if (file_exists($year_file)) {
        $year_from_file = trim(file_get_contents($year_file));

        if ($year_from_file !== '') {
            $academic_year = $year_from_file;
        }
    }

    /*
     * If your year file is actually called current_year.txt,
     * this also supports it.
     */

    $correct_year_file = dirname(__DIR__, 2) . '/current_year.txt';

    if (file_exists($correct_year_file)) {
        $year_from_file = trim(file_get_contents($correct_year_file));

        if ($year_from_file !== '') {
            $academic_year = $year_from_file;
        }
    }

    /* =========================================================
       4. GET CURRENT TERM
       ========================================================= */

    $term = 'Term 3';

    $term_file = dirname(__DIR__, 2) . '/current_term.txt';

    if (file_exists($term_file)) {
        $term_from_file = trim(file_get_contents($term_file));

        if ($term_from_file !== '') {
            $term = $term_from_file;
        }
    }

    /* =========================================================
       5. VALIDATE INPUT
       ========================================================= */

    if ($category_name === '') {
        throw new Exception('CAT name is required.');
    }

    if (!is_numeric($total_marks) || (float)$total_marks <= 0) {
        throw new Exception('Total marks must be greater than 0.');
    }

    if ($class_id <= 0) {
        throw new Exception('Please select a class.');
    }

    if ($subject_id <= 0) {
        throw new Exception('Please select a subject.');
    }

    $total_marks = (float)$total_marks;

    /* =========================================================
       6. CHECK marks_categories STRUCTURE
       ========================================================= */

    $columnsStmt = $pdo->query("SHOW COLUMNS FROM marks_categories");

    $columns = [];

    while ($row = $columnsStmt->fetch(PDO::FETCH_ASSOC)) {
        $columns[] = $row['Field'];
    }

    /* =========================================================
       7. BUILD INSERT BASED ON ACTUAL COLUMNS
       ========================================================= */

    $insertColumns = [];
    $insertValues  = [];
    $params        = [];

    /*
     * CAT NAME
     */

    if (in_array('category_name', $columns)) {

        $insertColumns[] = 'category_name';
        $insertValues[]  = ':category_name';
        $params[':category_name'] = $category_name;

    } elseif (in_array('name', $columns)) {

        $insertColumns[] = 'name';
        $insertValues[]  = ':category_name';
        $params[':category_name'] = $category_name;

    } else {

        throw new Exception(
            'marks_categories does not contain category_name or name column.'
        );
    }

    /*
     * TOTAL MARKS
     */

    if (in_array('total_marks', $columns)) {

        $insertColumns[] = 'total_marks';
        $insertValues[]  = ':total_marks';
        $params[':total_marks'] = $total_marks;

    } elseif (in_array('max_marks', $columns)) {

        $insertColumns[] = 'max_marks';
        $insertValues[]  = ':total_marks';
        $params[':total_marks'] = $total_marks;

    } else {

        throw new Exception(
            'marks_categories does not contain total_marks or max_marks column.'
        );
    }

    /*
     * CLASS
     *
     * Only insert class_id if it REALLY exists.
     * This prevents the error you are currently getting.
     */

    if (in_array('class_id', $columns)) {

        $insertColumns[] = 'class_id';
        $insertValues[]  = ':class_id';
        $params[':class_id'] = $class_id;
    }

    /*
     * SUBJECT
     */

    if (in_array('subject_id', $columns)) {

        $insertColumns[] = 'subject_id';
        $insertValues[]  = ':subject_id';
        $params[':subject_id'] = $subject_id;
    }

    /*
     * TEACHER
     */

    if (in_array('teacher_id', $columns)) {

        $insertColumns[] = 'teacher_id';
        $insertValues[]  = ':teacher_id';
        $params[':teacher_id'] = $teacher_id;
    }

    /*
     * ACADEMIC YEAR
     */

    if (in_array('academic_year', $columns)) {

        $insertColumns[] = 'academic_year';
        $insertValues[]  = ':academic_year';
        $params[':academic_year'] = $academic_year;

    } elseif (in_array('year', $columns)) {

        $insertColumns[] = 'year';
        $insertValues[]  = ':academic_year';
        $params[':academic_year'] = $academic_year;
    }

    /*
     * TERM
     */

    if (in_array('term', $columns)) {

        $insertColumns[] = 'term';
        $insertValues[]  = ':term';
        $params[':term'] = $term;

    } elseif (in_array('current_term', $columns)) {

        $insertColumns[] = 'current_term';
        $insertValues[]  = ':term';
        $params[':term'] = $term;
    }

    /*
     * CREATED AT
     */

    if (in_array('created_at', $columns)) {

        $insertColumns[] = 'created_at';
        $insertValues[]  = 'NOW()';
    }

    /* =========================================================
       8. CREATE CAT
       ========================================================= */

    $sql = "
        INSERT INTO marks_categories
        (" . implode(', ', $insertColumns) . ")
        VALUES
        (" . implode(', ', $insertValues) . ")
    ";

    $stmt = $pdo->prepare($sql);

    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }

    $stmt->execute();

    $category_id = (int)$pdo->lastInsertId();

    /* =========================================================
       9. SUCCESS
       ========================================================= */

    echo json_encode([
        'success' => true,
        'message' => 'CAT created successfully.',
        'category_id' => $category_id,
        'category_name' => $category_name,
        'total_marks' => $total_marks,
        'class_id' => $class_id,
        'subject_id' => $subject_id,
        'teacher_id' => $teacher_id,
        'academic_year' => $academic_year,
        'term' => $term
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
?>