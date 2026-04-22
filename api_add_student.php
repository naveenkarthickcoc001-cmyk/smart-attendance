<?php
require_once 'db.php';
header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name'] ?? '');
    $roll_no = trim($_POST['roll_no'] ?? '');
    $dept = trim($_POST['dept'] ?? '');

    if (empty($name) || empty($roll_no) || empty($dept)) {
        echo json_encode(["status" => "error", "message" => "All fields are required."]);
        exit;
    } 
    
    try {
        $stmt = $pdo->prepare("INSERT INTO students (name, roll_no, dept) VALUES (?, ?, ?)");
        $stmt->execute([$name, $roll_no, $dept]);
        echo json_encode(["status" => "success", "message" => "Student Added Successfully!"]);
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) { 
            echo json_encode(["status" => "error", "message" => "Roll number already exists. Please choose a different one."]);
        } else {
            echo json_encode(["status" => "error", "message" => "Database Error: " . $e->getMessage()]);
        }
    }
} else {
    echo json_encode(["status" => "error", "message" => "Invalid Request"]);
}
?>
