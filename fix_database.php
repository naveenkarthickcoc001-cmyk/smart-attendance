<?php
/**
 * fix_database.php
 * ONE-TIME FIX SCRIPT — Run this once in browser, then DELETE it.
 * Fixes all missing columns and constraints in the database.
 */
require_once 'db.php';

$results = [];

// Helper to run a query and record result
function runFix($conn, $label, $sql) {
    global $results;
    if ($conn->query($sql)) {
        $results[] = ['status' => 'OK',  'label' => $label, 'note' => 'Success'];
    } else {
        // Ignore "duplicate column" errors (1060) — already exists = fine
        if ($conn->errno === 1060 || $conn->errno === 1061 || $conn->errno === 1062) {
            $results[] = ['status' => 'SKIP', 'label' => $label, 'note' => 'Already exists (OK)'];
        } else {
            $results[] = ['status' => 'ERR', 'label' => $label, 'note' => $conn->error];
        }
    }
}

// ── FIX 1: Add email column to students ─────────────────────────
runFix($conn, 'students.email column',
    "ALTER TABLE students ADD COLUMN email VARCHAR(100) DEFAULT NULL AFTER dept"
);

// ── FIX 2: Add phone column to students ─────────────────────────
runFix($conn, 'students.phone column',
    "ALTER TABLE students ADD COLUMN phone VARCHAR(15) DEFAULT NULL AFTER email"
);

// ── FIX 3: Add marked_at column to attendance ────────────────────
runFix($conn, 'attendance.marked_at column',
    "ALTER TABLE attendance ADD COLUMN marked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER status"
);

// ── FIX 4: Add UNIQUE KEY on (student_id, date) to prevent duplicates ──
runFix($conn, 'attendance UNIQUE KEY (student_id, date)',
    "ALTER TABLE attendance ADD UNIQUE KEY unique_attendance (student_id, date)"
);

// ── FIX 5: Ensure dept column is wide enough ─────────────────────
runFix($conn, 'students.dept column width (100 chars)',
    "ALTER TABLE students MODIFY COLUMN dept VARCHAR(100) NOT NULL"
);

// ── VERIFY: Show final table structures ─────────────────────────
$studentsDesc  = [];
$attendanceDesc = [];

$r = $conn->query("DESCRIBE students");
while ($row = $r->fetch_assoc()) $studentsDesc[] = $row;

$r = $conn->query("DESCRIBE attendance");
while ($row = $r->fetch_assoc()) $attendanceDesc[] = $row;

// Count records
$studentCount    = $conn->query("SELECT COUNT(*) AS c FROM students")->fetch_assoc()['c'];
$attendanceCount = $conn->query("SELECT COUNT(*) AS c FROM attendance")->fetch_assoc()['c'];

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>DB Fix | Smart Attendance</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet"/>
  <style>
    *{box-sizing:border-box;margin:0;padding:0}
    body{font-family:'Inter',sans-serif;background:#0d1117;color:#e2e8f0;min-height:100vh;padding:2rem}
    .container{max-width:860px;margin:0 auto}
    h1{font-size:1.8rem;font-weight:800;background:linear-gradient(90deg,#3B82F6,#10B981);-webkit-background-clip:text;-webkit-text-fill-color:transparent;margin-bottom:.5rem}
    .subtitle{color:#64748b;margin-bottom:2rem;font-size:.9rem}
    .card{background:#161b27;border:1px solid rgba(255,255,255,.08);border-radius:14px;padding:1.5rem;margin-bottom:1.5rem}
    h2{font-size:1rem;font-weight:700;margin-bottom:1rem;color:#94a3b8;text-transform:uppercase;letter-spacing:.06em}
    table{width:100%;border-collapse:collapse;font-size:.85rem}
    th{padding:.6rem 1rem;text-align:left;background:#1d2535;color:#64748b;font-size:.72rem;text-transform:uppercase;letter-spacing:.06em}
    td{padding:.65rem 1rem;border-bottom:1px solid rgba(255,255,255,.05);color:#e2e8f0}
    tr:last-child td{border-bottom:none}
    .ok   {color:#10B981;font-weight:700}
    .skip {color:#F59E0B;font-weight:700}
    .err  {color:#EF4444;font-weight:700}
    .badge{display:inline-block;padding:.2rem .6rem;border-radius:99px;font-size:.75rem;font-weight:600}
    .b-green{background:rgba(16,185,129,.15);color:#10B981;border:1px solid rgba(16,185,129,.3)}
    .b-blue {background:rgba(59,130,246,.15);color:#3B82F6;border:1px solid rgba(59,130,246,.3)}
    .warning{background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.3);border-radius:10px;padding:1rem 1.25rem;margin-bottom:1.5rem;color:#EF4444;font-size:.9rem;font-weight:600}
    .btn-home{display:inline-block;margin-top:1.5rem;padding:.7rem 1.5rem;background:linear-gradient(135deg,#3B82F6,#2563eb);color:#fff;border-radius:99px;text-decoration:none;font-weight:600;font-size:.9rem}
  </style>
</head>
<body>
<div class="container">

  <h1>🔧 Database Fix Script</h1>
  <p class="subtitle">Smart Attendance System — One-time database repair</p>

  <div class="warning">
    ⚠️ DELETE this file after use: <strong>fix_database.php</strong><br>
    Never leave fix scripts publicly accessible on a live server.
  </div>

  <!-- Fix Results -->
  <div class="card">
    <h2>Fix Results</h2>
    <table>
      <thead><tr><th>Status</th><th>Fix Applied</th><th>Note</th></tr></thead>
      <tbody>
        <?php foreach ($results as $r): ?>
        <tr>
          <td class="<?= strtolower($r['status']) ?>"><?= $r['status'] ?></td>
          <td><?= htmlspecialchars($r['label']) ?></td>
          <td><?= htmlspecialchars($r['note']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Student Table Structure -->
  <div class="card">
    <h2>students table structure
      <span class="badge b-green" style="margin-left:.75rem"><?= $studentCount ?> records</span>
    </h2>
    <table>
      <thead><tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr></thead>
      <tbody>
        <?php foreach ($studentsDesc as $col): ?>
        <tr>
          <td><strong><?= htmlspecialchars($col['Field']) ?></strong></td>
          <td><?= htmlspecialchars($col['Type']) ?></td>
          <td><?= htmlspecialchars($col['Null']) ?></td>
          <td><?= htmlspecialchars($col['Key']) ?></td>
          <td><?= htmlspecialchars($col['Default'] ?? 'NULL') ?></td>
          <td><?= htmlspecialchars($col['Extra']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Attendance Table Structure -->
  <div class="card">
    <h2>attendance table structure
      <span class="badge b-blue" style="margin-left:.75rem"><?= $attendanceCount ?> records</span>
    </h2>
    <table>
      <thead><tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr></thead>
      <tbody>
        <?php foreach ($attendanceDesc as $col): ?>
        <tr>
          <td><strong><?= htmlspecialchars($col['Field']) ?></strong></td>
          <td><?= htmlspecialchars($col['Type']) ?></td>
          <td><?= htmlspecialchars($col['Null']) ?></td>
          <td><?= htmlspecialchars($col['Key']) ?></td>
          <td><?= htmlspecialchars($col['Default'] ?? 'NULL') ?></td>
          <td><?= htmlspecialchars($col['Extra']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <a href="index.html" class="btn-home">🏠 Go to Dashboard</a>

</div>
</body>
</html>
