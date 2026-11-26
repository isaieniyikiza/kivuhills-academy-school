<?php
header('Content-Type: application/json; charset=utf-8');
session_start();

if(!isset($_SESSION['teacher_id'])){
    echo json_encode(['success'=>false,'message'=>'Unauthorized access.']);
    exit;
}

require_once __DIR__.'/../../db.php';

$teacher_id=(int)$_SESSION['teacher_id'];
$class_id=isset($_GET['class_id'])?(int)$_GET['class_id']:0;
$subject_id=isset($_GET['subject_id'])?(int)$_GET['subject_id']:0;

if(!$class_id||!$subject_id){
    echo json_encode(['success'=>false,'message'=>'Class and subject are required.']);
    exit;
}

try{

    /* Check teacher is assigned to the subject */
    $stmt=$pdo->prepare("
        SELECT id
        FROM subject_teacher_assignments
        WHERE teacher_id=? AND subject_id=? AND is_active=1
        LIMIT 1
    ");
    $stmt->execute([$teacher_id,$subject_id]);

    if(!$stmt->fetch()){
        echo json_encode([
            'success'=>false,
            'message'=>'You are not assigned to this subject.'
        ]);
        exit;
    }

    /* Check teacher is assigned to the class */
    $csv=__DIR__.'/../../admin/nyacyina/setting/teacher_class_assignments.csv';

    $classAssigned=false;

    if(file_exists($csv)){
        $handle=fopen($csv,'r');

        if($handle){
            while(($row=fgetcsv($handle))!==false){

                if(count($row)<5) continue;

                if(
                    (int)($row[1]??0)===$teacher_id &&
                    (int)($row[3]??0)===$class_id
                ){
                    $classAssigned=true;
                    break;
                }
            }

            fclose($handle);
        }
    }

    if(!$classAssigned){
        echo json_encode([
            'success'=>false,
            'message'=>'You are not assigned to this class.'
        ]);
        exit;
    }

    /*
     * Get categories from database.
     *
     * Adjust the selected columns only if your
     * marks_categories table uses different names.
     */

    $stmt=$pdo->prepare("
        SELECT *
        FROM marks_categories
        WHERE class_id=?
        AND subject_id=?
        ORDER BY id DESC
    ");

    $stmt->execute([$class_id,$subject_id]);

    $categories=$stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success'=>true,
        'categories'=>$categories,
        'total'=>count($categories)
    ],JSON_UNESCAPED_UNICODE);

}catch(PDOException $e){

    echo json_encode([
        'success'=>false,
        'message'=>'Database error: '.$e->getMessage()
    ]);
}
?>