<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Smart Attendance</title>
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
            <a href="report.php">Reports</a>
            <a href="settings.php" class="active">Settings</a>
        </div>
    </nav>
    <div class="container">
        <div class="card">
            <h2>System Preferences & Settings</h2>
            <p style="color: var(--text-muted); margin-bottom: 20px;">This file was generated on the fly to demonstrate how I can create brand new files and link them natively to your system.</p>
            
            <div class="alert alert-success">
                <strong>New Component Connected!</strong> I have safely modified your <code>index.html</code> code to route to this brand new <code>settings.php</code> file.
            </div>

            <form>
                <div class="form-group">
                    <label>Push Notification Alerts</label>
                    <select>
                        <option>Enabled</option>
                        <option>Disabled</option>
                    </select>
                </div>
                <div style="margin-top: 1rem;">
                    <button type="button" onclick="alert('This is a test settings button!')">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
