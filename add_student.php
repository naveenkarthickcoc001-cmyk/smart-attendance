<?php
/**
 * add_student.php - Backend API for student registration
 * Handles POST requests to add new students to the database
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once 'db.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSON(['success' => false, 'message' => 'Only POST requests allowed'], 405);
}

// Read & decode JSON body
$body = file_get_contents('php://input');
$data = json_decode($body, true);

// Fallback to form-encoded POST data
if (empty($data)) {
    $data = $_POST;
}

// Validate required fields
$name    = trim($data['name']    ?? '');
$roll_no = trim($data['roll_no'] ?? '');
$dept    = trim($data['dept']    ?? '');
$email   = trim($data['email']   ?? '');
$phone   = trim($data['phone']   ?? '');

if (empty($name) || empty($roll_no) || empty($dept)) {
    sendJSON(['success' => false, 'message' => 'Name, Roll Number, and Department are required'], 400);
}

// Validate name length
if (strlen($name) < 2 || strlen($name) > 100) {
    sendJSON(['success' => false, 'message' => 'Name must be between 2 and 100 characters'], 400);
}

// Validate roll number format (alphanumeric + dash/underscore)
if (!preg_match('/^[A-Za-z0-9_-]{2,20}$/', $roll_no)) {
    sendJSON(['success' => false, 'message' => 'Roll number must be 2-20 alphanumeric characters'], 400);
}

// Validate email (optional)
if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendJSON(['success' => false, 'message' => 'Invalid email address'], 400);
}

// Validate phone (optional) - exactly 10 digits
if (!empty($phone) && !preg_match('/^[0-9]{10}$/', $phone)) {
    sendJSON(['success' => false, 'message' => 'Phone must be exactly 10 digits'], 400);
}

// Normalize roll number to uppercase before storing
$roll_no = strtoupper($roll_no);

// Check for duplicate roll number using prepared statement (safe)
$check = $conn->prepare("SELECT id FROM students WHERE roll_no = ?");
$check->bind_param('s', $roll_no);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    $check->close();
    sendJSON(['success' => false, 'message' => "Roll number '$roll_no' already exists"], 409);
}
$check->close();

// Insert new student using prepared statement (prevents SQL injection)
$stmt = $conn->prepare(
    "INSERT INTO students (name, roll_no, dept, email, phone) VALUES (?, ?, ?, ?, ?)"
);
$stmt->bind_param('sssss', $name, $roll_no, $dept, $email, $phone);

if ($stmt->execute()) {
    $newId = $conn->insert_id;
    $stmt->close();
    $conn->close();
    sendJSON([
        'success' => true,
        'message' => "Student '$name' registered successfully!",
        'student' => [
            'id'      => $newId,
            'name'    => $name,
            'roll_no' => $roll_no,
            'dept'    => $dept,
            'email'   => $email,
            'phone'   => $phone
        ]
    ]);
} else {
    $errMsg = $stmt->error;
    $stmt->close();
    $conn->close();
    sendJSON(['success' => false, 'message' => 'Failed to register student: ' . $errMsg], 500);
}
?>
