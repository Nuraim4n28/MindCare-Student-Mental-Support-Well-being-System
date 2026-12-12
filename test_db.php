<?php
require_once "db.php";
echo "Connected successfully to database: " . htmlspecialchars($database);
$conn->close();
?>
