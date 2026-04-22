<?php
/**
 * Database connection using PDO.
 * Easy to configure and secure against SQL injection by using prepared statements.
 */

$host = 'localhost';
$dbname = 'smart_attendance';
$user = 'root';
$pass = 'naveen2006'; // Default XAMPP/WAMP empty password

try {
    // Creating the PDO instance
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    
    // Set attributes for error handling
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // On failure, display error and stop execution
    die("<h3>Database Connection Error:</h3> <p>" . $e->getMessage() . "</p><p>Please ensure your MySQL server is running and the database 'smart_attendance' is created using database.sql.</p>");
}
?>
