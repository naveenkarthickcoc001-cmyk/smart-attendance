<?php
require_once 'db.php';
$msg = "";
$msg_class = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $roll_no = trim($_POST['roll_no']);
    $dept = trim($_POST['dept']);

    if (empty($name) || empty($roll_no) || empty($dept)) {
        $msg = "All fields are required.";
        $msg_class = "alert-danger";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO students (name, roll_no, dept) VALUES (?, ?, ?)");
            $stmt->execute([$name, $roll_no, $dept]);
            $msg = "Student Added Successfully!";
            $msg_class = "alert-success";
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) { // Integrity constraint violation (Duplicate)
                $msg = "Roll number already exists. Please choose a different one.";
            } else {
                $msg = "Database Error: " . $e->getMessage();
            }
            $msg_class = "alert-danger";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Student - Smart Attendance</title>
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
            <a href="add_student.php" class="active">Add Student</a>
            <a href="mark_attendance.php">Mark Attendance</a>
            <a href="report.php">Reports</a>
        </div>
    </nav>

    <div class="container">
        <div class="card" style="max-width: 600px; margin: 0 auto;">
            <h2>Register New Student</h2>
            <p style="color: var(--text-muted); margin-bottom: 20px;">Register a student into a department for tracking attendance.</p>
            
            <?php if ($msg): ?>
                <div class="alert <?= $msg_class ?>"><?= $msg ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="name">Student Full Name</label>
                    <input type="text" id="name" name="name" required placeholder="e.g. John Doe">
                </div>
                
                <div class="form-group">
                    <label for="roll_no">Roll Number</label>
                    <input type="text" id="roll_no" name="roll_no" required placeholder="e.g. CSE101">
                </div>

                <div class="form-group">
                    <label for="dept">Department</label>
                    <select id="dept" name="dept" required>
                        <option value="">Select Department</option>
                        <option value="Computer Science">Computer Science</option>
                        <option value="Electronics and Communication">Electronics and Communication</option>
                        <option value="Information Technology">Information Technology</option>
                        <option value="Mechanical Engineering">Mechanical Engineering</option>
                    </select>
                </div>
                
                <button type="submit">Register Student</button>
            </form>
        </div>
    </div>
</body>
</html>
