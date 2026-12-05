
<?php

session_start();

// Only allow POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Method not allowed.");
}

// Verify CSRF token
$token = $_POST['csrf_token'] ?? '';

if (!is_string($token) ||
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $token)) {

    http_response_code(403);
    exit("Invalid request.");
}

// Clear session data
$_SESSION = [];

// Destroy session
session_destroy();

// Return to login page
header("Location: login.php");
exit;

?>
