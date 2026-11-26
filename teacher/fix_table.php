<?php
require_once '../db.php';

try {
    // Check if column exists first
    $stmt = $pdo->query("SHOW COLUMNS FROM assessments LIKE 'teacher_id'");
    if ($stmt->rowCount() == 0) {
        // Add the column
        $pdo->exec("ALTER TABLE assessments ADD COLUMN teacher_id INT NOT NULL DEFAULT 0 AFTER teacher");
        echo "✅ Column 'teacher_id' added successfully!<br>";
    } else {
        echo "✅ Column 'teacher_id' already exists.<br>";
    }
    
    // Check if correct_answers column exists in questions table
    $stmt = $pdo->query("SHOW COLUMNS FROM questions LIKE 'correct_answers'");
    if ($stmt->rowCount() == 0) {
        // Add correct_answers column if it doesn't exist
        $pdo->exec("ALTER TABLE questions ADD COLUMN correct_answers JSON AFTER option_f");
        echo "✅ Column 'correct_answers' added successfully!<br>";
    } else {
        echo "✅ Column 'correct_answers' already exists.<br>";
    }
    
    echo "<br>✅ All fixes applied! You can now use the Assessment Builder.";
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
    echo "<br>Make sure the tables exist. You may need to create them first.";
}
?>