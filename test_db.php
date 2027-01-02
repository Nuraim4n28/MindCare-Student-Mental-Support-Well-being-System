<?php
// Load database connection and configuration variables
require_once "db.php";

// Output connection confirmation with escaped database name
echo "Connected successfully to database: " . htmlspecialchars($database);

// Close the database connection
$conn->close();
?>