<?php
// ================================================================
//  db.php — Database Connection
//  Place this file in the SAME folder as api.php and index.php
//  Edit the credentials below to match your XAMPP/WAMP/server setup
// ================================================================

define('DB_HOST', 'localhost');   // usually localhost
define('DB_USER', 'root');        // your MySQL username
define('DB_PASS', '');            // your MySQL password (blank for XAMPP default)
define('DB_NAME', 'digital_library');
define('DB_PORT', 3306);          // default MySQL port

function getDB(): mysqli {
    static $conn = null;
    if ($conn !== null) return $conn;

    mysqli_report(MYSQLI_REPORT_OFF); // Handle errors manually
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

    if ($conn->connect_error) {
        http_response_code(500);
        // FIX: Do NOT expose raw connect_error to the browser (leaks credentials).
        // Log it server-side instead, and return a generic message.
        error_log('DB connection failed: ' . $conn->connect_error);
        echo json_encode([
            'success' => false,
            'error'   => 'Database connection failed. Check server logs.'
        ]);
        exit;
    }

    $conn->set_charset('utf8mb4');
    return $conn;
}
