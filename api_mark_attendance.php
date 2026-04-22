<?php
require_once 'db.php';
header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Read raw JSON from request body instead of $_POST since JS fetch sends stringified JSON 
    $data = json_decode(file_get_contents('php://input'), true);
    $date = $data['date'] ?? '';
    $records = $data['status'] ?? [];
    
    if (empty($date)) {
        echo json_encode(["status" => "error", "message" => "Date is missing."]);
        exit;
    }
    
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO attendance (student_id, date, status) VALUES (?, ?, ?) 
                               ON DUPLICATE KEY UPDATE status = VALUES(status)");
        foreach ($records as $student_id => $status) {
            $stmt->execute([$student_id, $date, $status]);
        }
        $pdo->commit();
        echo json_encode(["status" => "success", "message" => "Successfully saved attendance!"]);
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
    
} else if ($_SERVER["REQUEST_METHOD"] == "GET") {
    $dept = $_GET['dept'] ?? '';
    $date = $_GET['date'] ?? '';
    
    if (empty($dept)) {
        echo json_encode([]);
        exit;
    }
    
    $stmt = $pdo->prepare("SELECT * FROM students WHERE dept = ? ORDER BY roll_no ASC");
    $stmt->execute([$dept]);
    $students_list = $stmt->fetchAll();
    
    $existing = [];
    if (!empty($date)) {
        $stmt_att = $pdo->prepare("SELECT student_id, status FROM attendance WHERE date = ?");
        $stmt_att->execute([$date]);
        while ($row = $stmt_att->fetch()) {
            $existing[$row['student_id']] = $row['status'];
        }
    }
    
    // Stitch pre-existing attendance cleanly
    foreach ($students_list as &$student) {
        $student['current_status'] = $existing[$student['id']] ?? null;
    }
    
    echo json_encode($students_list);
}
?>
