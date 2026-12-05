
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

$message = "";

// Add category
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
                    "INSERT INTO categories
                    (category_name, description)
                    VALUES (?, ?)"
                );

                $stmt->execute([
                    $categoryName,
                    $description !== '' ? $description : null
                ]);

                $_SESSION['category_message'] =
                    "Category added successfully.";

                header("Location: index.php");
                exit;

            } catch (PDOException $e) {

                if ($e->getCode() === '23000') {
                    $message = "This category already exists.";
                } else {
                    $message = "Unable to add category.";
                }

            }
        }
    }
}

// Display success message
if (isset($_SESSION['category_message'])) {
    $message = $_SESSION['category_message'];
    unset($_SESSION['category_message']);
}

// Fetch categories
$stmt = $pdo->query(
    "SELECT * FROM categories ORDER BY created_at DESC"
);

$categories = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>InsightFlow | Categories</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f6fb;
            color: #1e293b;
            padding: 30px;
        }

        .container {
            max-width: 1000px;
            margin: auto;
        }

        h1 {
            margin-bottom: 10px;
        }

        .subtitle {
            color: #64748b;
            margin-bottom: 25px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
        }

        .card h3 {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        input, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            margin-bottom: 18px;
        }

        textarea {
            resize: vertical;
        }

        button {
            background: #2563eb;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }

        th {
            background: #f8fafc;
        }

        .message {
            background: #dcfce7;
            color: #166534;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .back {
            display: inline-block;
            margin-bottom: 20px;
            color: #2563eb;
            text-decoration: none;
        }
    </style>
</head>

<body>

<div class="container">

    <a href="../dashboard/index.php" class="back">
        ← Back to Dashboard
    </a>

    <h1>Category Management</h1>

    <p class="subtitle">
        Add and manage your product categories.
    </p>

    <?php if ($message !== ''): ?>
        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- Add Category Form -->

    <div class="card">

        <h3>Add New Category</h3>

        <form method="POST" action="index.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"
            >

            <label>Category Name</label>

            <input
                type="text"
                name="category_name"
                placeholder="Example: Electronics"
                maxlength="100"
                required
            >

            <label>Description</label>

            <textarea
                name="description"
                rows="4"
                placeholder="Enter category description"
            ></textarea>

            <button type="submit">
                Add Category
            </button>

        </form>

    </div>

    <!-- Category List -->

    <div class="card">

        <h3>All Categories</h3>

        <table>

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Category Name</th>
                    <th>Description</th>
                    <th>Created At</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($categories) > 0): ?>

                    <?php foreach ($categories as $category): ?>

                        <tr>

                            <td>
                                <?php echo (int)$category['id']; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($category['category_name']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($category['description'] ?? ''); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($category['created_at']); ?>
                            </td>

                            <td>
    <a href="edit.php?id=<?php echo (int)$category['id']; ?>">
        Edit
    </a>

    <form action="delete.php" method="POST"
          style="display:inline;"
          onsubmit="return confirm('Are you sure you want to delete this category?');">

        <input type="hidden" name="id"
               value="<?php echo (int)$category['id']; ?>">

        <input type="hidden" name="csrf_token"
               value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

        <button type="submit"
                style="background:#ef4444; padding:8px 12px;">
            Delete
        </button>

    </form>
</td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5">No categories found.</td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</body>
</html>
