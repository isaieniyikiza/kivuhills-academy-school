<?php
header('Content-Type: application/json; charset=utf-8');
session_start();

if(!isset($_SESSION['teacher_id']) || empty($_SESSION['teacher_id'])){
    echo json_encode(['success'=>false,'message'=>'Unauthorized. Please login first.']);
    exit;
}

$teacher_id=(int)$_SESSION['teacher_id'];
$class_id=isset($_GET['class_id'])?(int)$_GET['class_id']:0;
$subject_id=isset($_GET['subject_id'])?(int)$_GET['subject_id']:0;
$category_id=isset($_GET['category_id'])?(int)$_GET['category_id']:0;

if(!$class_id || !$subject_id || !$category_id){
    echo json_encode(['success'=>false,'message'=>'Class, subject, and category are required.']);
    exit;
}

$dbPath=__DIR__.'/../../db.php';
if(!file_exists($dbPath)){
    echo json_encode(['success'=>false,'message'=>'Database connection file not found.']);
    exit;
}
require_once $dbPath;

try{
    // Verify teacher is assigned to subject
    $stmt=$pdo->prepare("SELECT id FROM subject_teacher_assignments WHERE teacher_id=? AND subject_id=? AND is_active=1 LIMIT 1");
    $stmt->execute([$teacher_id,$subject_id]);
    if(!$stmt->fetch()){
        echo json_encode(['success'=>false,'message'=>'You are not assigned to this subject.']);
        exit;
    }

    // Get class and subject names
    $stmt=$pdo->prepare("SELECT class_name FROM classes WHERE id=?");
    $stmt->execute([$class_id]);
    $class=$stmt->fetch(PDO::FETCH_ASSOC);
    
    $stmt=$pdo->prepare("SELECT subject_name FROM subjects WHERE id=?");
    $stmt->execute([$subject_id]);
    $subject=$stmt->fetch(PDO::FETCH_ASSOC);

    // Get category info
    $stmt=$pdo->prepare("SELECT * FROM marks_categories WHERE id=? AND class_id=? AND subject_id=?");
    $stmt->execute([$category_id,$class_id,$subject_id]);
    $category=$stmt->fetch(PDO::FETCH_ASSOC);
    
    if(!$category){
        echo json_encode(['success'=>false,'message'=>'Category not found.']);
        exit;
    }

    // Get students in the class
    $stmt=$pdo->prepare("SELECT id, student_name, student_code, photo FROM students WHERE class_id=? ORDER BY student_name ASC");
    $stmt->execute([$class_id]);
    $students=$stmt->fetchAll(PDO::FETCH_ASSOC);

    if(!$students){
        echo json_encode(['success'=>false,'message'=>'No students found in this class.']);
        exit;
    }

    // Build CSV path
    $classFolder=preg_replace('/[^A-Za-z0-9_-]/','_',trim($class['class_name']));
    $subjectFolder=preg_replace('/[^A-Za-z0-9_-]/','_',trim($subject['subject_name']));
    $marksRoot=__DIR__.'/../../marks';
    $categoryName=$category['category_name']??'';
    $catFileName=preg_replace('/[^A-Za-z0-9_-]/','_',trim($categoryName)).'.csv';
    $csvFile=$marksRoot.DIRECTORY_SEPARATOR.$classFolder.DIRECTORY_SEPARATOR.$subjectFolder.DIRECTORY_SEPARATOR.$catFileName;

    // Read marks from CSV
    $marksData=[];
    if(file_exists($csvFile)){
        $handle=fopen($csvFile,'r');
        if($handle){
            $header=fgetcsv($handle);
            if($header){
                $categoryIndex=array_search('marks', $header);
                if($categoryIndex!==false){
                    while(($row=fgetcsv($handle))!==false){
                        if(isset($row[0])){
                            $marksData[$row[0]]=$row[$categoryIndex]??'';
                        }
                    }
                }
            }
            fclose($handle);
        }
    }

    // Combine student data with marks
    $result=[];
    foreach($students as $student){
        $photo=$student['photo']??'';
        if($photo && strpos($photo,'/')!==0 && strpos($photo,'http')!==0){
            $photo='/nyacyina/admin/'.$photo;
        }
        if(!$photo){
            $photo='/nyacyina/admin/uploads/students/default.png';
        }
        
        $result[]=[
            'id'=>$student['id'],
            'student_id'=>$student['id'],
            'student_name'=>$student['student_name'],
            'student_code'=>$student['student_code']??'',
            'photo'=>$photo,
            'photo_url'=>$photo,
            'mark'=>$marksData[$student['id']]??''
        ];
    }

    echo json_encode([
        'success'=>true,
        'students'=>$result,
        'count'=>count($result),
        'category'=>$category
    ],JSON_UNESCAPED_UNICODE);

}catch(PDOException $e){
    echo json_encode(['success'=>false,'message'=>'Database error: '.$e->getMessage()]);
}catch(Exception $e){
    echo json_encode(['success'=>false,'message'=>'Server error: '.$e->getMessage()]);
}
?>