<?php
header('Content-Type: application/json');

$csvFile = '../nyacyina/setting/teacher_class_assignments.csv';

// ============================================
// 1. Map teacher IDs → photo paths from DB
// ============================================
$teacherPhotos = [];

require_once "../../db.php";

try {
    // Your teachers table only has the column: profile_image
    $stmt = $pdo->query("SELECT id, profile_image FROM teachers");

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $photoPath = trim($row['profile_image'] ?? '');

        if ($photoPath === '') {
            continue;
        }

        // Clean the path stored in DB
        // Example DB value: uploads/teacher_profile/cd2a0983fa8e49e00721557dd7...
        $cleanPath = ltrim($photoPath, '/');
        $cleanPath = preg_replace('#^(\.\./)+#', '', $cleanPath);          // remove leading ../
        $cleanPath = preg_replace('#^/?nyacyina/admin/#', '', $cleanPath); // remove if already present
        $cleanPath = preg_replace('#^/?admin/#', '', $cleanPath);          // remove admin/ if present

        // Final public path that the browser can use
        $finalPhotoPath = '/nyacyina/admin/' . ltrim($cleanPath, '/');

        $teacherPhotos[$row['id']] = $finalPhotoPath;
    }
} catch (Exception $e) {
    // Keep the API working even if DB fails
    $teacherPhotos = [];
}

// ============================================
// 2. Read teacher ↔ class assignments from CSV
// ============================================
$assignments = [];

if (file_exists($csvFile)) {
    if (($handle = fopen($csvFile, 'r')) !== false) {
        while (($row = fgetcsv($handle)) !== false) {
            // Need at least: id, teacher_id, teacher_name, class_id, class_name
            if (count($row) < 5) {
                continue;
            }

            $teacherId = $row[1];
            $photo     = $teacherPhotos[$teacherId] ?? '';

            $assignments[] = [
                'id'            => $row[0],
                'teacher_id'    => $row[1],
                'teacher_name'  => $row[2],
                'class_id'      => $row[3],
                'class_name'    => $row[4],
                'assigned_at'   => $row[5] ?? '',
                'profile_photo' => $photo,
                'teacher_photo' => $photo,
                'photo'         => $photo
            ];
        }
        fclose($handle);
    }
}

// Sort newest first
usort($assignments, function ($a, $b) {
    return (int)$b['id'] - (int)$a['id'];
});

// ============================================
// 3. Return JSON response
// ============================================
echo json_encode([
    'success' => true,
    'data'    => $assignments,
    'count'   => count($assignments)
], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);