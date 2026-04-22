<?php
require_once 'db.php';

// Assume maximum working days in a hypothetical month/semester for predictive analysis
// Here we use 30 as a constant constraint for the model.
$MAX_WORKING_DAYS = 30;

// Gather total days marked across the system just for reference
$stmt = $pdo->query("SELECT COUNT(DISTINCT date) as sys_total_days FROM attendance");
$system_total_days = $stmt->fetch()['sys_total_days'];

// Student metrics and attendance history query
$query = "
    SELECT 
        s.id, 
        s.name, 
        s.roll_no, 
        s.dept,
        COUNT(a.id) as marked_days,
        SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) as present_days,
        SUM(CASE WHEN a.status = 'Absent' THEN 1 ELSE 0 END) as absent_days
    FROM students s
    LEFT JOIN attendance a ON s.id = a.student_id
    GROUP BY s.id
    ORDER BY s.roll_no ASC
";
$students = $pdo->query($query)->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - Smart Attendance</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav>
        <div class="brand">
            <img src="logo.png" alt="Logo" style="height: 32px; border-radius: 4px;">
            Smart Attendance
        </div>
        <div class="nav-links">
            <a href="index.html">Dashboard</a>
            <a href="add_student.php">Add Student</a>
            <a href="mark_attendance.php">Mark Attendance</a>
            <a href="report.php" class="active">Reports</a>
        </div>
    </nav>

    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
            <h1>Attendance Reports & Status Alerts</h1>
        </div>
        
        <div class="alert" style="background-color: #f0f9ff; border: 1px solid #bae6fd; color: #0369a1;">
            <strong>Prediction Algorithm Setup:</strong> The system estimates the student's final trajectory assuming a <strong><?= $MAX_WORKING_DAYS ?> day</strong> evaluation period.
        </div>

        <div class="card table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Roll No</th>
                        <th>Name</th>
                        <th>Present / Total Days</th>
                        <th>Current %</th>
                        <th>Prediction & Alert</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                        <?php 
                            $marked = (int)$student['marked_days'];
                            $present = (int)$student['present_days'];
                            
                            $current_pct = 0;
                            if ($marked > 0) {
                                $current_pct = ($present / $marked) * 100;
                            }
                            
                            // Algorithm to predict if they fall short
                            $days_remaining = max(0, $MAX_WORKING_DAYS - $marked);
                            $max_possible_present = $present + $days_remaining;
                            
                            // Prevent division by zero mathematically if max days is 0. 
                            $max_possible_pct = ($MAX_WORKING_DAYS > 0) ? ($max_possible_present / $MAX_WORKING_DAYS) * 100 : 0;
                            
                            $alert_html = "";
                            $row_class = "";

                            if ($marked == 0) {
                                $alert_html = "<span class='badge' style='background-color: #e5e7eb; color: #374151'>No Data</span>";
                            } else {
                                if ($max_possible_pct < 75) {
                                    // Even with perfect future attendance, they will fall below 75%
                                    $row_class = "danger-row";
                                    $alert_html = "<span class='badge absent'>Danger: Cannot reach 75%</span>";
                                } else if ($current_pct < 75) {
                                    // Currently below 75%, need to improve
                                    $row_class = "warning-row";
                                    $alert_html = "<span class='badge' style='background-color:#fef3c7; color:#b45309;'>Warning: Dropping below 75%</span>";
                                } else {
                                    // Safety: currently >= 75%
                                    $alert_html = "<span class='badge present'>Safe Track</span>";
                                }
                            }
                            
                            // Hard Highlight logic for current low percentage (per requirements: "Highlight low attendance students in red")
                            $pct_class = ($current_pct < 75 && $current_pct > 0) ? "low-attendance" : "";
                        ?>
                        <tr class="<?= $row_class ?>">
                            <td><?= htmlspecialchars($student['roll_no']) ?></td>
                            <td><?= htmlspecialchars($student['name']) ?></td>
                            <td><?= $present ?> / <?= $marked ?></td>
                            <td class="<?= $pct_class ?>">
                                <?= $marked > 0 ? number_format($current_pct, 1) . "%" : "N/A" ?>
                            </td>
                            <td><?= $alert_html ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
