<?php
header('Content-Type: application/json; charset=utf-8');
session_start();

if(!isset($_SESSION['teacher_id']) || empty($_SESSION['teacher_id'])){
    echo json_encode([
        'success'=>false,
        'message'=>'Unauthorized. Please login first.'
    ]);
    exit;
}

$teacher_id=(int)$_SESSION['teacher_id'];

$dbPath=__DIR__.'/../../db.php';

if(!file_exists($dbPath)){
    echo json_encode([
        'success'=>false,
        'message'=>'Database connection file not found.'
    ]);
    exit;
}

require_once $dbPath;

try{

    /* Get the real columns from marks_categories */
    $columns=$pdo->query("SHOW COLUMNS FROM marks_categories")->fetchAll(PDO::FETCH_COLUMN);

    /*
     * Find the column used for the CAT name.
     * This prevents the "Unknown column mc.name" error.
     */
    $nameColumn=null;

    foreach(['name','category_name','cat_name','title'] as $column){
        if(in_array($column,$columns,true)){
            $nameColumn=$column;
            break;
        }
    }

    if(!$nameColumn){
        echo json_encode([
            'success'=>false,
            'message'=>'Could not find the CAT name column in marks_categories.',
            'available_columns'=>$columns
        ]);
        exit;
    }

    /*
     * Check other required columns
     */
    $required=[
        'id',
        'total_marks',
        'class_id',
        'subject_id',
        'academic_year',
        'term',
        'created_by',
        'created_at'
    ];

    foreach($required as $column){
        if(!in_array($column,$columns,true)){
            echo json_encode([
                'success'=>false,
                'message'=>"Column '$column' does not exist in marks_categories.",
                'available_columns'=>$columns
            ]);
            exit;
        }
    }

    /*
     * Retrieve all CATs created by this teacher
     */
    $sql="
        SELECT
            mc.id,
            mc.`$nameColumn` AS category_name,
            mc.total_marks,
            mc.class_id,
            mc.subject_id,
            mc.academic_year,
            mc.term,
            mc.created_by,
            mc.created_at,
            c.class_name,
            s.subject_name
        FROM marks_categories mc
        LEFT JOIN classes c ON c.id=mc.class_id
        LEFT JOIN subjects s ON s.id=mc.subject_id
        WHERE mc.created_by=?
        ORDER BY mc.created_at DESC, mc.id DESC
    ";

    $stmt=$pdo->prepare($sql);
    $stmt->execute([$teacher_id]);

    $categories=$stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success'=>true,
        'count'=>count($categories),
        'categories'=>$categories
    ],JSON_UNESCAPED_UNICODE);

}catch(PDOException $e){

    echo json_encode([
        'success'=>false,
        'message'=>'Database error: '.$e->getMessage()
    ]);

}catch(Exception $e){

    echo json_encode([
        'success'=>false,
        'message'=>'Server error: '.$e->getMessage()
    ]);
}
?>