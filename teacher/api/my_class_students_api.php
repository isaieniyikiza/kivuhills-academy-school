<?php

header('Content-Type: application/json; charset=utf-8');
session_start();

/*
|--------------------------------------------------------------------------
| MY CLASS STUDENTS API
|--------------------------------------------------------------------------
| Returns students belonging to a selected class.
|
| Database:
|   students
|
| Important:
|   student_name  -> student's name
|   student_code  -> student's code
|   photo         -> uploads/students/filename.jpg
|
| Photo returned to frontend:
|   /nyacyina/admin/uploads/students/filename.jpg
|--------------------------------------------------------------------------
*/


/*
|--------------------------------------------------------------------------
| 1. SECURITY
|--------------------------------------------------------------------------
*/

if (
    !isset($_SESSION['teacher_id']) ||
    empty($_SESSION['teacher_id'])
) {

    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized. Please login first.',
        'code' => 'UNAUTHORIZED'
    ]);

    exit;
}

$teacher_id = (int) $_SESSION['teacher_id'];


/*
|--------------------------------------------------------------------------
| 2. GET CLASS ID
|--------------------------------------------------------------------------
*/

$class_id = isset($_GET['class_id'])
    ? (int) $_GET['class_id']
    : 0;

if ($class_id <= 0) {

    echo json_encode([
        'success' => false,
        'message' => 'A valid class_id is required.',
        'code' => 'INVALID_CLASS'
    ]);

    exit;
}


/*
|--------------------------------------------------------------------------
| 3. DATABASE CONNECTION
|--------------------------------------------------------------------------
*/

$dbPath = __DIR__ . '/../../db.php';

if (!file_exists($dbPath)) {

    $dbPath = __DIR__ . '/../../../db.php';
}

if (!file_exists($dbPath)) {

    echo json_encode([
        'success' => false,
        'message' => 'Database connection file not found.',
        'path_checked' => $dbPath
    ]);

    exit;
}

require_once $dbPath;


/*
|--------------------------------------------------------------------------
| 4. VERIFY CLASS EXISTS
|--------------------------------------------------------------------------
*/

try {

    $stmt = $pdo->prepare("
        SELECT
            id,
            class_name
        FROM classes
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([
        $class_id
    ]);

    $class = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$class) {

        echo json_encode([
            'success' => false,
            'message' => 'Selected class does not exist.'
        ]);

        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | 5. VERIFY TEACHER IS ASSIGNED TO CLASS
    |--------------------------------------------------------------------------
    |
    | Your system appears to use:
    |
    | teacher_class_assignments.csv
    |
    | We check the database table first if it exists,
    | then check the CSV.
    |
    */

    $teacherAssigned = false;


    /*
    |--------------------------------------------------------------------------
    | OPTION A: DATABASE TABLE
    |--------------------------------------------------------------------------
    */

    try {

        $stmt = $pdo->prepare("
            SELECT 1
            FROM teacher_class_assignments
            WHERE teacher_id = ?
            AND class_id = ?
            LIMIT 1
        ");

        $stmt->execute([
            $teacher_id,
            $class_id
        ]);

        if ($stmt->fetch()) {

            $teacherAssigned = true;
        }

    } catch (PDOException $e) {

        /*
        Table may not exist.
        Continue to CSV check.
        */
    }


    /*
    |--------------------------------------------------------------------------
    | OPTION B: CSV
    |--------------------------------------------------------------------------
    */

    if (!$teacherAssigned) {

        $possibleCsvFiles = [

            __DIR__ .
            '/../../admin/nyacyina/setting/teacher_class_assignments.csv',

            __DIR__ .
            '/../../admin/setting/teacher_class_assignments.csv',

            __DIR__ .
            '/../../../admin/nyacyina/setting/teacher_class_assignments.csv',

            __DIR__ .
            '/../../../admin/setting/teacher_class_assignments.csv'

        ];


        foreach ($possibleCsvFiles as $assignmentCsv) {

            if (!file_exists($assignmentCsv)) {
                continue;
            }


            $handle = fopen(
                $assignmentCsv,
                'r'
            );

            if ($handle === false) {
                continue;
            }


            while (($row = fgetcsv($handle)) !== false) {

                if (count($row) < 4) {
                    continue;
                }


                /*
                CSV expected:

                0 = assignment id
                1 = teacher id
                2 = teacher name
                3 = class id
                4 = class name
                */


                $csvTeacherId =
                    isset($row[1])
                    ? (int) trim($row[1])
                    : 0;


                $csvClassId =
                    isset($row[3])
                    ? (int) trim($row[3])
                    : 0;


                if (
                    $csvTeacherId === $teacher_id &&
                    $csvClassId === $class_id
                ) {

                    $teacherAssigned = true;

                    break;
                }
            }


            fclose($handle);


            if ($teacherAssigned) {
                break;
            }
        }
    }


    /*
    |--------------------------------------------------------------------------
    | 6. SECURITY CHECK
    |--------------------------------------------------------------------------
    */

    if (!$teacherAssigned) {

        echo json_encode([
            'success' => false,
            'message' => 'You are not assigned to this class.',
            'teacher_id' => $teacher_id,
            'class_id' => $class_id
        ]);

        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | 7. GET STUDENTS
    |--------------------------------------------------------------------------
    |
    | IMPORTANT:
    |
    | Your table uses:
    |
    | student_name
    |
    | NOT:
    |
    | full_name
    |
    */

    $stmt = $pdo->prepare("
        SELECT
            id,
            student_name,
            student_code,
            class_id,
            gender,
            photo
        FROM students
        WHERE class_id = ?
        ORDER BY student_name ASC
    ");

    $stmt->execute([
        $class_id
    ]);

    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);


    /*
    |--------------------------------------------------------------------------
    | 8. PROCESS STUDENT DATA
    |--------------------------------------------------------------------------
    */

    $studentList = [];


    foreach ($students as $student) {

        /*
        |--------------------------------------------------------------------------
        | PHOTO
        |--------------------------------------------------------------------------
        |
        | Database example:
        |
        | uploads/students/student_1786275864_84923a4e.jpeg
        |
        | Browser path:
        |
        | /nyacyina/admin/uploads/students/
        |
        */

        $photo = trim(
            $student['photo'] ?? ''
        );


        if ($photo !== '') {

            /*
            Remove Windows slashes.
            */

            $photo = str_replace(
                '\\',
                '/',
                $photo
            );


            /*
            Remove leading slash.
            */

            $photo = ltrim(
                $photo,
                '/'
            );


            /*
            If database already contains
            nyacyina/admin, don't duplicate it.
            */

            if (
                strpos(
                    $photo,
                    'nyacyina/admin/'
                ) === 0
            ) {

                $photoUrl =
                    '/' . $photo;

            } else {

                /*
                Database normally stores:
                uploads/students/filename.jpg

                Convert to:
                /nyacyina/admin/uploads/students/filename.jpg
                */

                $photoUrl =
                    '/nyacyina/admin/' .
                    $photo;
            }

        } else {

            /*
            Default student photo
            */

            $photoUrl =
                '/nyacyina/admin/uploads/students/default.png';
        }


        /*
        |--------------------------------------------------------------------------
        | STUDENT RESPONSE
        |--------------------------------------------------------------------------
        */

        $studentList[] = [

            'id' =>
                (int) $student['id'],

            'student_name' =>
                $student['student_name'] ?? '',

            'student_code' =>
                $student['student_code'] ?? '',

            'class_id' =>
                (int) $student['class_id'],

            'gender' =>
                $student['gender'] ?? '',

            'photo' =>
                $photoUrl,

            /*
            Frontend compatibility
            */

            'profile_photo' =>
                $photoUrl

        ];
    }


    /*
    |--------------------------------------------------------------------------
    | 9. SUCCESS
    |--------------------------------------------------------------------------
    */

    echo json_encode([

        'success' => true,

        'message' =>
            'Students loaded successfully.',

        'class' => [

            'id' =>
                (int) $class['id'],

            'class_name' =>
                $class['class_name']

        ],

        'teacher_id' =>
            $teacher_id,

        'students' =>
            $studentList,

        'count' =>
            count($studentList)

    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);


} catch (PDOException $e) {

    /*
    |--------------------------------------------------------------------------
    | DATABASE ERROR
    |--------------------------------------------------------------------------
    */

    echo json_encode([

        'success' => false,

        'message' =>
            'Database error while loading students.',

        'error' =>
            $e->getMessage(),

        'code' =>
            $e->getCode()

    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);


} catch (Exception $e) {

    echo json_encode([

        'success' => false,

        'message' =>
            'Server error while loading students.',

        'error' =>
            $e->getMessage()

    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}
?>