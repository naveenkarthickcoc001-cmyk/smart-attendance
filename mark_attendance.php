<?php
require_once 'db.php';
$msg = "";
$msg_class = "";

// Handle Saving Attendance
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_attendance'])) {
    $date = $_POST['date'];
    $records = $_POST['status'] ?? [];
    
    if (empty($date)) {
        $msg = "Please select a date.";
        $msg_class = "alert-danger";
    } else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO attendance (student_id, date, status) VALUES (?, ?, ?) 
                                   ON DUPLICATE KEY UPDATE status = VALUES(status)");
            
            foreach ($records as $student_id => $status) {
                // $status can be Present or Absent
                $stmt->execute([$student_id, $date, $status]);
            }
            $pdo->commit();
            $msg = "Attendance successfully saved for " . htmlspecialchars($date) . "!";
            $msg_class = "alert-success";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $msg = "Error saving attendance: " . $e->getMessage();
            $msg_class = "alert-danger";
        }
    }
}

// Variables for filtering
$dept_filter = $_GET['dept'] ?? '';
$date_filter = $_GET['date'] ?? date('Y-m-d');

// Fetch students if a department is selected
$students = [];
// Also fetch existing attendance logic so we can pre-select radio buttons if already marked
$existing_attendance = [];

if ($dept_filter) {
    // Get students
    $stmt = $pdo->prepare("SELECT * FROM students WHERE dept = ? ORDER BY roll_no ASC");
    $stmt->execute([$dept_filter]);
    $students = $stmt->fetchAll();

    // Get existing attendance for the selected date
    if ($date_filter) {
        $stmt_att = $pdo->prepare("SELECT student_id, status FROM attendance WHERE date = ?");
        $stmt_att->execute([$date_filter]);
        while ($row = $stmt_att->fetch()) {
            $existing_attendance[$row['student_id']] = $row['status'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mark Attendance - Smart Attendance</title>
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
            <a href="mark_attendance.php" class="active">Mark Attendance</a>
            <a href="report.php">Reports</a>
        </div>
    </nav>

    <div class="container">
        <div class="card">
            <h2>Mark Daily Attendance</h2>
            
            <?php if ($msg): ?>
                <div class="alert <?= $msg_class ?>"><?= $msg ?></div>
            <?php endif; ?>

            <form method="GET" action="" style="flex-direction: row; align-items: flex-end; flex-wrap: wrap;">
                <div class="form-group" style="flex: 1; min-width: 200px;">
                    <label for="dept">Select Department</label>
                    <select id="dept" name="dept" required onchange="this.form.submit()">
                        <option value="">-- Choose --</option>
                        <option value="Computer Science" <?= $dept_filter == 'Computer Science' ? 'selected' : '' ?>>Computer Science</option>
                        <option value="Electronics and Communication" <?= $dept_filter == 'Electronics and Communication' ? 'selected' : '' ?>>Electronics and Communication</option>
                        <option value="Information Technology" <?= $dept_filter == 'Information Technology' ? 'selected' : '' ?>>Information Technology</option>
                        <option value="Mechanical Engineering" <?= $dept_filter == 'Mechanical Engineering' ? 'selected' : '' ?>>Mechanical Engineering</option>
                    </select>
                </div>
                
                <div class="form-group" style="flex: 1; min-width: 200px;">
                    <label for="date">Date</label>
                    <input type="date" id="date" name="date" value="<?= htmlspecialchars($date_filter) ?>" required onchange="this.form.submit()">
                </div>
            </form>
        </div>

        <?php if ($dept_filter): ?>
            <?php if (count($students) > 0): ?>
                <div class="card">
                    <h3>Student List: <?= htmlspecialchars($dept_filter) ?></h3>
                    <p style="color: var(--text-muted); margin-bottom: 1rem;">Mark attendance for date: <strong><?= htmlspecialchars($date_filter) ?></strong></p>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="date" value="<?= htmlspecialchars($date_filter) ?>">
                        
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Roll Number</th>
                                        <th>Name</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($students as $student): ?>
                                        <?php 
                                            // Determine pre-selected status
                                            $curr_status = $existing_attendance[$student['id']] ?? ''; 
                                        ?>
                                        <tr>
                                            <td><?= htmlspecialchars($student['roll_no']) ?></td>
                                            <td><?= htmlspecialchars($student['name']) ?></td>
                                            <td>
                                                <div class="status-radios">
                                                    <label>
                                                        <input type="radio" required name="status[<?= $student['id'] ?>]" value="Present" <?= $curr_status == 'Present' ? 'checked' : '' ?>>
                                                        <span style="color: #10b981; font-weight: 500;">Present</span>
                                                    </label>
                                                    <label>
                                                        <input type="radio" required name="status[<?= $student['id'] ?>]" value="Absent" <?= $curr_status == 'Absent' ? 'checked' : '' ?>>
                                                        <span style="color: #ef4444; font-weight: 500;">Absent</span>
                                                    </label>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div style="margin-top: 2rem;">
                            <button type="submit" name="save_attendance">Save Attendance</button>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <div class="alert alert-danger" style="margin-top: 1.5rem;">
                    No students found in this department. Go to "Add Student" to register some.
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>
