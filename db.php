<?php

// ==========================================
// DATABASE CONFIGURATION
// ==========================================

$host = "localhost";
$username = "root";
$password = "@Abcd1234";
$database = "mindcare_db";
$port     = "3306";

// ==========================================
// DATABASE CONNECTION
// ==========================================

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $conn = new mysqli($host, $username, $password, $database, $port);

    date_default_timezone_set('Asia/Kuala_Lumpur');

    $conn->query("SET time_zone = '+08:00'");

    $conn->set_charset("utf8mb4");

} catch (mysqli_sql_exception $e) {

    error_log("Database Connection Error: " . $e->getMessage());

    die("Database connection failed. Please check your local database configuration.");

}

?>
