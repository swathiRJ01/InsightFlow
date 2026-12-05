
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
$token = $_POST['csrf_token'] ?? '';

if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    $_SESSION['category_message'] = "Invalid request.";
    header("Location: index.php");
    exit;
}

// Validate category ID
$categoryId = filter_var(
    $_POST['id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$categoryId || $categoryId < 1) {
    $_SESSION['category_message'] = "Invalid category ID.";
    header("Location: index.php");
    exit;
}

try {

    // Check whether products use this category
    $check = $pdo->prepare(
        "SELECT COUNT(*) FROM products WHERE category_id = ?"
    );

    $check->execute([$categoryId]);

    $productCount = (int) $check->fetchColumn();

    if ($productCount > 0) {

        $_SESSION['category_message'] =
            "Cannot delete this category because products are assigned to it.";

    } else {

        // Delete category
        $stmt = $pdo->prepare(
            "DELETE FROM categories WHERE id = ?"
        );

        $stmt->execute([$categoryId]);

        if ($stmt->rowCount() > 0) {
            $_SESSION['category_message'] =
                "Category deleted successfully.";
        } else {
            $_SESSION['category_message'] =
                "Category not found.";
        }
    }

} catch (PDOException $e) {

    $_SESSION['category_message'] =
        "Unable to delete category.";

}

header("Location: index.php");
exit;

?>
