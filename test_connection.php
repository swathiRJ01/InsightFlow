
<?php

require_once "config/database.php";

echo "<h1>InsightFlow Database Test</h1>";

echo "<p>PHP successfully connected to MySQL!</p>";

// Check which database is connected
$stmt = $pdo->query("SELECT DATABASE() AS db_name");

$result = $stmt->fetch();

echo "<p>Connected Database: " .
     htmlspecialchars($result['db_name']) .
     "</p>";

?>
