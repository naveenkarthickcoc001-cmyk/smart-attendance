<?php
require_once 'db.php';
header('Content-Type: application/json');

$today = date('Y-m-d');

try {
    // Total Students
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM students");
    $total_students = $stmt->fetch()['count'];

    // Today's attendance
    $stmt = $pdo->prepare("SELECT status, COUNT(*) as count FROM attendance WHERE date = ? GROUP BY status");
    $stmt->execute([$today]);
    $today_attendance = $stmt->fetchAll();

    $present_today = 0;
    $absent_today = 0;
    foreach ($today_attendance as $row) {
        if ($row['status'] == 'Present') $present_today = $row['count'];
        if ($row['status'] == 'Absent') $absent_today = $row['count'];
    }

    // Chart data (Last 5 days attendance trend)
    $stmt = $pdo->query("SELECT date, 
        SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as absent_count
        FROM attendance 
        GROUP BY date 
        ORDER BY date DESC LIMIT 5");
    $trend_data = $stmt->fetchAll();

    // Reverse to chronological order mapping to left-to-right on chart
    $trend_data = array_reverse($trend_data);

    echo json_encode([
        'total_students' => $total_students,
        'present_today' => $present_today,
        'absent_today' => $absent_today,
        'unmarked_today' => $total_students - ($present_today + $absent_today),
        'trend' => $trend_data
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>
