<?php

header('Content-Type: application/json; charset=utf-8');

session_start();

/*
|--------------------------------------------------------------------------
| 1. CHECK TEACHER LOGIN
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION['teacher_id']) || empty($_SESSION['teacher_id'])) {

    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized. Please login as a teacher.',
        'code' => 'UNAUTHORIZED'
    ]);

    exit;
}

$teacher_id = (int) $_SESSION['teacher_id'];


/*
|--------------------------------------------------------------------------
| 2. DATABASE CONNECTION
|--------------------------------------------------------------------------
*/

$dbPath = __DIR__ . '/../../db.php';

if (!file_exists($dbPath)) {

    echo json_encode([
        'success' => false,
        'message' => 'Database connection file not found.',
        'code' => 'DB_FILE_NOT_FOUND'
    ]);

    exit;
}

require_once $dbPath;


/*
|--------------------------------------------------------------------------
| 3. GET TEACHER INFORMATION
|--------------------------------------------------------------------------
*/

try {

    $stmt = $pdo->prepare("
        SELECT
            id,
            full_name,
            username,
            profile_image
        FROM teachers
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([$teacher_id]);

    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);


    if (!$teacher) {

        echo json_encode([
            'success' => false,
            'message' => 'Teacher account was not found.',
            'code' => 'TEACHER_NOT_FOUND'
        ]);

        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | 4. CSV FILE LOCATION
    |--------------------------------------------------------------------------
    |
    | Based on your assignment API:
    |
    | nyacyina/
    | ├── admin/
    | │   └── nyacyina/
    | │       └── setting/
    | │           └── teacher_class_assignments.csv
    | |
    | └── teacher/
    |     └── api/
    |
    |--------------------------------------------------------------------------
    */

    $csvFile = __DIR__ .
        '/../../admin/nyacyina/setting/teacher_class_assignments.csv';


    /*
    |--------------------------------------------------------------------------
    | 5. CHECK CSV
    |--------------------------------------------------------------------------
    */

    if (!file_exists($csvFile)) {

        echo json_encode([
            'success' => true,
            'message' => 'No class assignments have been created yet.',
            'teacher' => [
                'id' => $teacher['id'],
                'full_name' => $teacher['full_name'],
                'username' => $teacher['username'],
                'profile_image' => $teacher['profile_image'] ?? ''
            ],
            'classes' => [],
            'total_classes' => 0
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | 6. OPEN CSV
    |--------------------------------------------------------------------------
    */

    $handle = fopen($csvFile, 'r');

    if ($handle === false) {

        echo json_encode([
            'success' => false,
            'message' => 'Unable to open teacher assignment file.',
            'code' => 'CSV_OPEN_ERROR'
        ]);

        exit;
    }


    $classes = [];


    /*
    |--------------------------------------------------------------------------
    | 7. READ ASSIGNMENTS
    |--------------------------------------------------------------------------
    */

    while (($row = fgetcsv($handle)) !== false) {

        /*
        Expected structure:

        0 = assignment ID
        1 = teacher ID
        2 = teacher name
        3 = class ID
        4 = class name
        5 = assigned date
        */

        if (count($row) < 5) {
            continue;
        }


        /*
        Skip header if CSV has one
        */

        if (
            isset($row[0]) &&
            strtolower(trim($row[0])) === 'id'
        ) {
            continue;
        }


        $assignment_id = trim($row[0] ?? '');
        $assignment_teacher_id = (int) ($row[1] ?? 0);
        $teacher_name = trim($row[2] ?? '');
        $class_id = trim($row[3] ?? '');
        $class_name = trim($row[4] ?? '');
        $assigned_at = trim($row[5] ?? '');


        /*
        |--------------------------------------------------------------------------
        | ONLY RETURN CURRENT TEACHER'S CLASSES
        |--------------------------------------------------------------------------
        */

        if ($assignment_teacher_id !== $teacher_id) {
            continue;
        }


        /*
        |--------------------------------------------------------------------------
        | IGNORE EMPTY CLASS
        |--------------------------------------------------------------------------
        */

        if ($class_id === '' || $class_name === '') {
            continue;
        }


        /*
        |--------------------------------------------------------------------------
        | ADD CLASS
        |--------------------------------------------------------------------------
        */

        $classes[] = [

            'id' => $class_id,

            'class_id' => $class_id,

            'class_name' => $class_name,

            'assignment_id' => $assignment_id,

            'teacher_id' => $assignment_teacher_id,

            'teacher_name' => $teacher_name,

            'assigned_at' => $assigned_at

        ];
    }


    fclose($handle);


    /*
    |--------------------------------------------------------------------------
    | 8. REMOVE DUPLICATE CLASSES
    |--------------------------------------------------------------------------
    */

    $uniqueClasses = [];

    foreach ($classes as $class) {

        $classId = (string) $class['class_id'];

        if (!isset($uniqueClasses[$classId])) {

            $uniqueClasses[$classId] = $class;
        }
    }


    $classes = array_values($uniqueClasses);


    /*
    |--------------------------------------------------------------------------
    | 9. SORT BY CLASS NAME
    |--------------------------------------------------------------------------
    */

    usort(
        $classes,
        function ($a, $b) {

            return strcasecmp(
                $a['class_name'],
                $b['class_name']
            );
        }
    );


    /*
    |--------------------------------------------------------------------------
    | 10. RESPONSE
    |--------------------------------------------------------------------------
    */

    echo json_encode([

        'success' => true,

        'message' =>
            'Assigned classes retrieved successfully.',

        'teacher' => [

            'id' => $teacher['id'],

            'full_name' => $teacher['full_name'],

            'username' => $teacher['username'],

            'profile_image' =>
                $teacher['profile_image'] ?? ''

        ],

        'classes' => $classes,

        'total_classes' => count($classes)

    ], JSON_UNESCAPED_UNICODE);


} catch (PDOException $e) {

    echo json_encode([

        'success' => false,

        'message' => 'Database error occurred.',

        'code' => 'DATABASE_ERROR'

    ]);

} catch (Exception $e) {

    echo json_encode([

        'success' => false,

        'message' => 'Server error occurred.',

        'code' => 'SERVER_ERROR'

    ]);
}

exit;

?>