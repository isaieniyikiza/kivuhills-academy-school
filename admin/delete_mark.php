
<?php
// delete_mark.php
header('Content-Type: application/json');

include "../db.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mark_id = intval($_POST['mark_id'] ?? 0);

    if ($mark_id > 0) {
        $stmt = $conn->prepare("DELETE FROM marks_entries WHERE id = ?");
        $stmt->bind_param("i", $mark_id);
        
        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Mark deleted successfully']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to delete mark']);
        }
        $stmt->close();
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid Mark ID']);
    }
}
$conn->close();
?>