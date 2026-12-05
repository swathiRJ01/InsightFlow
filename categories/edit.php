
<?php

session_start();

require_once __DIR__ . '/../config/database.php';

// Protect page
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

// Create CSRF token if needed
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get category ID
$categoryId = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$categoryId || $categoryId < 1) {
    header("Location: index.php");
    exit;
}

// Fetch category
$stmt = $pdo->prepare(
    "SELECT * FROM categories WHERE id = ?"
);
$stmt->execute([$categoryId]);

$category = $stmt->fetch();

if (!$category) {
    header("Location: index.php");
    exit;
}

$message = "";

// Update category
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        $message = "Invalid request. Please try again.";

    } else {

        $categoryName = trim($_POST['category_name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($categoryName === '') {

            $message = "Category name is required.";

        } elseif (strlen($categoryName) > 100) {

            $message = "Category name is too long.";

        } else {

            try {

                $stmt = $pdo->prepare(
                    "UPDATE categories
                     SET category_name = ?, description = ?
                     WHERE id = ?"
                );

                $stmt->execute([
                    $categoryName,
                    $description !== '' ? $description : null,
                    $categoryId
                ]);

                $_SESSION['category_message'] =
                    "Category updated successfully.";

                header("Location: index.php");
                exit;

            } catch (PDOException $e) {

                if ($e->getCode() === '23000') {
                    $message = "This category name already exists.";
                } else {
                    $message = "Unable to update category.";
                }

            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Category | InsightFlow</title>

    <style>

        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f6fb;
            padding: 40px 20px;
            color: #1e293b;
        }

        .container {
            max-width: 600px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
        }

        h2 {
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        input, textarea {
            width: 100%;
            padding: 12px;
            margin-bottom: 20px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
        }

        button {
            background: #2563eb;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        a {
            color: #2563eb;
            text-decoration: none;
            margin-left: 15px;
        }

        .message {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 6px;
        }

    </style>

</head>

<body>

<div class="container">

    <h2>Edit Category</h2>

    <?php if ($message !== ''): ?>

        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"
        >

        <label>Category Name</label>

        <input
            type="text"
            name="category_name"
            value="<?php echo htmlspecialchars($category['category_name']); ?>"
            maxlength="100"
            required
        >

        <label>Description</label>

        <textarea
            name="description"
            rows="5"
        ><?php echo htmlspecialchars($category['description'] ?? ''); ?></textarea>

        <button type="submit">Update Category</button>

        <a href="index.php">Cancel</a>

    </form>

</div>

</body>
</html>
