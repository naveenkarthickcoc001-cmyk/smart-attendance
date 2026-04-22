<?php
/**
 * report.php - Backend API for attendance reports & analytics
 * Provides: student list, monthly stats, date-wise records,
 *           shortage alerts, and attendance prediction
 *
 * Bug fixes applied:
 *  1. prediction 'remaining' now correctly uses the month being queried (not today's month)
 *  2. datewise action uses prepared statements (no SQL injection via raw $date/$dept)
 *  3. sanitize() removed - all DB queries use prepared statements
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

$action = $_GET['action'] ?? 'dashboard';

// ===================================================================
// ACTION: dashboard - Overview stats for the main dashboard page
// ===================================================================
if ($action === 'dashboard') {
    $today = date('Y-m-d');
    $month = date('Y-m');

    // Total number of registered students
    $totalStudents = $conn->query("SELECT COUNT(*) AS cnt FROM students")->fetch_assoc()['cnt'];

    // Count of students marked Present today
    $stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM attendance WHERE date = ? AND status = 'Present'");
    $stmt->bind_param('s', $today);
    $stmt->execute();
    $todayPresent = (int)$stmt->get_result()->fetch_assoc()['cnt'];
    $stmt->close();

    // Count of students marked Absent today
    $stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM attendance WHERE date = ? AND status = 'Absent'");
    $stmt->bind_param('s', $today);
    $stmt->execute();
    $todayAbsent = (int)$stmt->get_result()->fetch_assoc()['cnt'];
    $stmt->close();

    // Students below 75% this month
    $stmt = $conn->prepare("
        SELECT s.id, s.name, s.roll_no, s.dept,
               COUNT(a.id) AS total_days,
               SUM(CASE WHEN a.status='Present' THEN 1 ELSE 0 END) AS present_days,
               ROUND(SUM(CASE WHEN a.status='Present' THEN 1 ELSE 0 END) * 100.0 / COUNT(a.id), 1) AS percentage
        FROM students s
        INNER JOIN attendance a ON a.student_id = s.id AND DATE_FORMAT(a.date,'%Y-%m') = ?
        GROUP BY s.id
        HAVING total_days > 0 AND percentage < 75
        ORDER BY percentage ASC
    ");
    $stmt->bind_param('s', $month);
    $stmt->execute();
    $shortageResult   = $stmt->get_result();
    $shortageStudents = [];
    while ($row = $shortageResult->fetch_assoc()) {
        $shortageStudents[] = $row;
    }
    $stmt->close();

    // Department-wise attendance for current month
    $stmt = $conn->prepare("
        SELECT s.dept,
               COUNT(a.id) AS total,
               SUM(CASE WHEN a.status='Present' THEN 1 ELSE 0 END) AS present
        FROM students s
        LEFT JOIN attendance a ON a.student_id = s.id AND DATE_FORMAT(a.date,'%Y-%m') = ?
        GROUP BY s.dept
        ORDER BY s.dept
    ");
    $stmt->bind_param('s', $month);
    $stmt->execute();
    $deptResult = $stmt->get_result();
    $deptStats  = [];
    while ($row = $deptResult->fetch_assoc()) {
        $deptStats[] = $row;
    }
    $stmt->close();

    // Last 10 days attendance trend
    $trendResult = $conn->query("
        SELECT date,
               COUNT(*) AS total,
               SUM(CASE WHEN status='Present' THEN 1 ELSE 0 END) AS present
        FROM attendance
        GROUP BY date
        ORDER BY date DESC
        LIMIT 10
    ");
    $trend = [];
    while ($row = $trendResult->fetch_assoc()) {
        $trend[] = [
            'date'       => $row['date'],
            'percentage' => $row['total'] > 0 ? round($row['present'] * 100 / $row['total'], 1) : 0
        ];
    }
    $trend = array_reverse($trend); // Chronological order for chart

    sendJSON([
        'success'           => true,
        'total_students'    => (int)$totalStudents,
        'today_present'     => $todayPresent,
        'today_absent'      => $todayAbsent,
        'shortage_students' => $shortageStudents,
        'dept_stats'        => $deptStats,
        'trend'             => $trend,
        'today'             => $today,
        'month'             => $month
    ]);
}

// ===================================================================
// ACTION: monthly - Monthly report + prediction for all students
// ===================================================================
elseif ($action === 'monthly') {
    $month = $_GET['month'] ?? date('Y-m');

    if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
        sendJSON(['success' => false, 'message' => 'Invalid month format. Use YYYY-MM'], 400);
    }

    $stmt = $conn->prepare("
        SELECT s.id, s.name, s.roll_no, s.dept,
               COUNT(a.id) AS total_days,
               SUM(CASE WHEN a.status='Present' THEN 1 ELSE 0 END) AS present_days,
               SUM(CASE WHEN a.status='Absent'  THEN 1 ELSE 0 END) AS absent_days,
               ROUND(
                 COALESCE(
                   SUM(CASE WHEN a.status='Present' THEN 1 ELSE 0 END) * 100.0 / NULLIF(COUNT(a.id),0),
                 0), 1
               ) AS percentage
        FROM students s
        LEFT JOIN attendance a ON a.student_id = s.id AND DATE_FORMAT(a.date,'%Y-%m') = ?
        GROUP BY s.id
        ORDER BY s.dept, s.roll_no
    ");
    $stmt->bind_param('s', $month);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();

    // ---------------------------------------------------------------
    // BUG FIX: Compute 'remaining' days based on the QUERIED month,
    // not always the current month. For past months, remaining = 0.
    // ---------------------------------------------------------------
    $monthYear  = (int)substr($month, 0, 4);
    $monthNum   = (int)substr($month, 5, 2);
    $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $monthNum, $monthYear);

    $currentMonthStr = date('Y-m');
    if ($month === $currentMonthStr) {
        // Current month: remaining = days left after today
        $todayDay   = (int)date('j');
        $currentDay = min($todayDay, $daysInMonth);
        $remaining  = max(0, $daysInMonth - $currentDay);
    } else {
        // Past month: month is finished, no days remaining
        $remaining = 0;
    }

    $records = [];
    while ($row = $result->fetch_assoc()) {
        $row['shortage'] = ($row['total_days'] > 0 && (float)$row['percentage'] < 75);

        $present = (int)$row['present_days'];
        $total   = (int)$row['total_days'];

        // Prediction using linear (average-based) projection
        // Best case: student attends ALL remaining classes
        $bestCase = ($total + $remaining) > 0
            ? round(($present + $remaining) / ($total + $remaining) * 100, 1)
            : 0;

        // Worst case: student misses ALL remaining classes
        $worstCase = ($total + $remaining) > 0
            ? round($present / ($total + $remaining) * 100, 1)
            : 0;

        // Expected: student maintains their current attendance rate
        $currentRate  = $total > 0 ? $present / $total : 0;
        $expectedCase = ($total + $remaining) > 0
            ? round(($present + $currentRate * $remaining) / ($total + $remaining) * 100, 1)
            : 0;

        // How many MORE classes a student must attend to reach 75%
        $needsToAttend = 0;
        if ($remaining > 0 && $worstCase < 75) {
            $needed = (int)ceil(0.75 * ($total + $remaining) - $present);
            $needsToAttend = max(0, min($needed, $remaining));
        }

        $row['prediction'] = [
            'best_case'          => $bestCase,
            'worst_case'         => $worstCase,
            'expected_case'      => $expectedCase,
            'days_remaining'     => $remaining,
            'will_fall_below_75' => $expectedCase < 75,
            'needs_to_attend'    => $needsToAttend
        ];

        $records[] = $row;
    }

    sendJSON(['success' => true, 'month' => $month, 'records' => $records]);
}

// ===================================================================
// ACTION: datewise - Attendance records for a specific date
// Bug fix: now uses prepared statements instead of raw SQL string
// ===================================================================
elseif ($action === 'datewise') {
    $date = $_GET['date'] ?? date('Y-m-d');
    $dept = trim($_GET['dept'] ?? '');

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        sendJSON(['success' => false, 'message' => 'Invalid date format. Use YYYY-MM-DD'], 400);
    }

    if (!empty($dept)) {
        // With department filter - use prepared statement with dept param
        $stmt = $conn->prepare("
            SELECT s.id, s.name, s.roll_no, s.dept,
                   COALESCE(a.status, 'Not Marked') AS status
            FROM students s
            LEFT JOIN attendance a ON a.student_id = s.id AND a.date = ?
            WHERE s.dept = ?
            ORDER BY s.dept, s.roll_no
        ");
        $stmt->bind_param('ss', $date, $dept);
    } else {
        // No department filter
        $stmt = $conn->prepare("
            SELECT s.id, s.name, s.roll_no, s.dept,
                   COALESCE(a.status, 'Not Marked') AS status
            FROM students s
            LEFT JOIN attendance a ON a.student_id = s.id AND a.date = ?
            ORDER BY s.dept, s.roll_no
        ");
        $stmt->bind_param('s', $date);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();

    $records      = [];
    $presentCount = 0;
    $absentCount  = 0;

    while ($row = $result->fetch_assoc()) {
        $records[] = $row;
        if ($row['status'] === 'Present') {
            $presentCount++;
        } elseif ($row['status'] === 'Absent') {
            $absentCount++;
        }
    }

    sendJSON([
        'success'       => true,
        'date'          => $date,
        'records'       => $records,
        'present_count' => $presentCount,
        'absent_count'  => $absentCount,
        'total'         => count($records)
    ]);
}

// ===================================================================
// ACTION: student - Detailed attendance for one specific student
// ===================================================================
elseif ($action === 'student') {
    $studentId = (int)($_GET['id'] ?? 0);
    $month     = trim($_GET['month'] ?? date('Y-m'));

    if ($studentId <= 0) {
        sendJSON(['success' => false, 'message' => 'Invalid student ID'], 400);
    }
    if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
        sendJSON(['success' => false, 'message' => 'Invalid month format. Use YYYY-MM'], 400);
    }

    // Fetch student info
    $stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
    $stmt->bind_param('i', $studentId);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$student) {
        sendJSON(['success' => false, 'message' => 'Student not found'], 404);
    }

    // Fetch attendance records for the requested month
    $stmt2 = $conn->prepare("
        SELECT date, status FROM attendance
        WHERE student_id = ? AND DATE_FORMAT(date,'%Y-%m') = ?
        ORDER BY date ASC
    ");
    $stmt2->bind_param('is', $studentId, $month);
    $stmt2->execute();
    $res = $stmt2->get_result();
    $stmt2->close();

    $records = [];
    $present = 0;
    $absent  = 0;

    while ($row = $res->fetch_assoc()) {
        $records[] = $row;
        if ($row['status'] === 'Present') {
            $present++;
        } else {
            $absent++;
        }
    }

    $total      = $present + $absent;
    $percentage = $total > 0 ? round($present * 100 / $total, 1) : 0;

    sendJSON([
        'success'    => true,
        'student'    => $student,
        'month'      => $month,
        'records'    => $records,
        'present'    => $present,
        'absent'     => $absent,
        'total'      => $total,
        'percentage' => $percentage,
        'shortage'   => $percentage < 75
    ]);
}

// ===================================================================
// ACTION: get_students - All registered students list
// ===================================================================
elseif ($action === 'get_students') {
    $result   = $conn->query("SELECT id, name, roll_no, dept FROM students ORDER BY dept, roll_no");
    $students = [];
    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }
    sendJSON(['success' => true, 'students' => $students]);
}

// ===================================================================
// ACTION: get_departments - Unique department list
// ===================================================================
elseif ($action === 'get_departments') {
    $result = $conn->query("SELECT DISTINCT dept FROM students ORDER BY dept");
    $depts  = [];
    while ($row = $result->fetch_assoc()) {
        $depts[] = $row['dept'];
    }
    sendJSON(['success' => true, 'departments' => $depts]);
}

// Unknown action fallback
else {
    sendJSON(['success' => false, 'message' => "Unknown action: " . htmlspecialchars($action)], 400);
}

$conn->close();
?>