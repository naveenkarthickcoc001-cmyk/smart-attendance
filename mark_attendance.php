<?php
/**
 * mark_attendance.php - Backend API for marking attendance
 * Handles GET (fetch students/records) and POST (save attendance)
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once 'db.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// ===================================================================
// GET: Fetch all students with attendance status for selected date
// ===================================================================
if ($method === 'GET' && $action === 'get_students') {
    $date = $_GET['date'] ?? date('Y-m-d');

    // Validate date format (YYYY-MM-DD)
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        sendJSON(['success' => false, 'message' => 'Invalid date format. Use YYYY-MM-DD'], 400);
    }

    // Validate date is not in the future
    if ($date > date('Y-m-d')) {
        sendJSON(['success' => false, 'message' => 'Cannot fetch attendance for a future date'], 400);
    }

    // Use prepared statement to prevent SQL injection
    $stmt = $conn->prepare("
        SELECT s.id, s.name, s.roll_no, s.dept,
               COALESCE(a.status, 'Not Marked') AS status
        FROM students s
        LEFT JOIN attendance a ON a.student_id = s.id AND a.date = ?
        ORDER BY s.dept, s.roll_no
    ");
    $stmt->bind_param('s', $date);
    $stmt->execute();
    $result = $stmt->get_result();

    $students = [];
    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }
    $stmt->close();

    // Bug fix: return empty array message when no students exist
    if (empty($students)) {
        sendJSON([
            'success'  => true,
            'students' => [],
            'date'     => $date,
            'message'  => 'No students registered yet. Please add students first.'
        ]);
    }

    sendJSON(['success' => true, 'students' => $students, 'date' => $date]);
}

// ===================================================================
// POST: Save bulk attendance for a given date
// ===================================================================
if ($method === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true);
    // Fallback to form POST
    if (empty($body)) {
        $body = $_POST;
    }

    $date       = trim($body['date']       ?? '');
    $attendance = $body['attendance'] ?? [];

    // Validate date
    if (empty($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        sendJSON(['success' => false, 'message' => 'Valid date is required (YYYY-MM-DD)'], 400);
    }

    // Prevent future-date marking
    if ($date > date('Y-m-d')) {
        sendJSON(['success' => false, 'message' => 'Cannot mark attendance for a future date'], 400);
    }

    if (empty($attendance) || !is_array($attendance)) {
        sendJSON(['success' => false, 'message' => 'Attendance data array is required'], 400);
    }

    $saved  = 0;
    $errors = [];

    // Prepare UPSERT statement (INSERT or UPDATE if same student+date exists)
    $stmt = $conn->prepare("
        INSERT INTO attendance (student_id, date, status)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE status = VALUES(status), marked_at = CURRENT_TIMESTAMP
    ");

    if (!$stmt) {
        sendJSON(['success' => false, 'message' => 'DB prepare failed: ' . $conn->error], 500);
    }

    foreach ($attendance as $record) {
        $studentId = (int)($record['student_id'] ?? 0);
        $status    = trim($record['status'] ?? '');

        // Validate each record individually
        if ($studentId <= 0) {
            $errors[] = "Invalid student_id: $studentId";
            continue;
        }
        if (!in_array($status, ['Present', 'Absent'], true)) {
            $errors[] = "Invalid status '$status' for student_id $studentId";
            continue;
        }

        $stmt->bind_param('iss', $studentId, $date, $status);
        if ($stmt->execute()) {
            $saved++;
        } else {
            $errors[] = "DB error for student_id $studentId: " . $stmt->error;
        }
    }

    $stmt->close();
    $conn->close();

    sendJSON([
        'success' => $saved > 0,
        'message' => $saved > 0
            ? "Saved attendance for $saved student(s)" . (count($errors) ? ' (' . count($errors) . ' skipped)' : '')
            : 'No records were saved. Check errors.',
        'saved'   => $saved,
        'errors'  => $errors
    ]);
}

// Fallback for any other request method/action
sendJSON(['success' => false, 'message' => 'Invalid request. Use GET?action=get_students or POST.'], 400);
?>
