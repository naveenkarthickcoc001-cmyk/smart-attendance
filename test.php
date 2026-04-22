<?php
$conn = new mysqli('127.0.0.1', 'root', '', 'smart_attendance', 3306);
if ($conn->connect_error) {
    echo 'Error: ' . $conn->connect_error;
} else {
    echo 'Connected successfully';
}
?>
