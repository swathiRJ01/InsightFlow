<?php

session_start();

require_once __DIR__ . '/../config/database.php';

// Protect page
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

// Allow only POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

// Validate CSRF token
if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    !is_string($_POST['csrf_token'] ?? '') ||
    !hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )
) {
    $_SESSION['product_message'] = "Invalid request.";
    header("Location: index.php");
    exit;
}

// Validate product ID
$productId = filter_var(
    $_POST['id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$productId || $productId < 1) {
    $_SESSION['product_message'] = "Invalid product ID.";
    header("Location: index.php");
    exit;
}

try {

    $stmt = $pdo->prepare(
        "DELETE FROM products WHERE id = ?"
    );

    $stmt->execute([$productId]);

    if ($stmt->rowCount() > 0) {
        $_SESSION['product_message'] =
            "Product deleted successfully.";
    } else {
        $_SESSION['product_message'] =
            "Product not found.";
    }

} catch (PDOException $e) {

    $_SESSION['product_message'] =
        "Unable to delete product. It may be linked to other records.";

}

header("Location: index.php");
exit;

?>