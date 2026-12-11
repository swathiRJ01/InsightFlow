<?php

session_start();

require_once __DIR__ . '/../config/database.php';

// Protect the page
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$errors = [];
$success = "";

// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fetch categories
$categoryQuery = $pdo->query(
    "SELECT id, category_name FROM categories ORDER BY category_name"
);

$categories = $categoryQuery->fetchAll();


// Fetch suppliers
$supplierQuery = $pdo->query(
    "SELECT id, supplier_name FROM suppliers ORDER BY supplier_name"
);

$suppliers = $supplierQuery->fetchAll();


// Default form values
$name = "";
$sku = "";
$description = "";
$categoryId = "";
$costPrice = "";
$sellingPrice = "";
$stockQuantity = "";
$reorderLevel = "5";
$supplierId = "";

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST['product_name'] ?? '');
    $sku = trim($_POST['sku'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $categoryId = $_POST['category_id'] ?? '';
    $supplierId = $_POST['supplier_id'] ?? '';
    $costPrice = trim($_POST['cost_price'] ?? '');
    $sellingPrice = trim($_POST['selling_price'] ?? '');
    $stockQuantity = trim($_POST['stock_quantity'] ?? '');
    $reorderLevel = trim($_POST['reorder_level'] ?? '5');

    $token = $_POST['csrf_token'] ?? '';

    // Validate CSRF
    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {
        $errors[] = "Invalid request. Please refresh the page.";
    }

    // Product name
    if ($name === '' || strlen($name) > 150) {
        $errors[] = "Enter a product name (maximum 150 characters).";
    }

    // SKU
    if ($sku === '' || strlen($sku) > 50) {
        $errors[] = "Enter a valid SKU (maximum 50 characters).";
    }

    // Category
    if ($categoryId !== '') {

        if (filter_var($categoryId, FILTER_VALIDATE_INT) === false) {
            $errors[] = "Please select a valid category.";
        } else {

            $checkCategory = $pdo->prepare(
                "SELECT id FROM categories WHERE id = ?"
            );

            $checkCategory->execute([(int)$categoryId]);

            if (!$checkCategory->fetch()) {
                $errors[] = "Selected category does not exist.";
            }
        }
    }


    // Supplier validation
if ($supplierId !== '') {

    if (
        filter_var($supplierId, FILTER_VALIDATE_INT) === false ||
        (int)$supplierId < 1
    ) {
        $errors[] = "Please select a valid supplier.";
    } else {

        $checkSupplier = $pdo->prepare(
            "SELECT id FROM suppliers WHERE id = ?"
        );

        $checkSupplier->execute([(int)$supplierId]);

        if (!$checkSupplier->fetch()) {
            $errors[] = "Selected supplier does not exist.";
        }
    }
}

    // Price validation
    if (!is_numeric($costPrice) ||
        (float)$costPrice < 0 ||
        (float)$costPrice > 99999999.99) {
        $errors[] = "Enter a valid cost price.";
    }

    if (!is_numeric($sellingPrice) ||
        (float)$sellingPrice < 0 ||
        (float)$sellingPrice > 99999999.99) {
        $errors[] = "Enter a valid selling price.";
    }

    // Stock validation
    if (filter_var($stockQuantity, FILTER_VALIDATE_INT) === false ||
        (int)$stockQuantity < 0) {
        $errors[] = "Stock quantity must be a non-negative whole number.";
    }

    if (filter_var($reorderLevel, FILTER_VALIDATE_INT) === false ||
        (int)$reorderLevel < 0) {
        $errors[] = "Reorder level must be a non-negative whole number.";
    }

    // Insert product
    if (empty($errors)) {

        try {

            $sql = "INSERT INTO products
        (category_id, supplier_id, product_name, sku, description,
         cost_price, selling_price, stock_quantity, reorder_level)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
    $categoryId === '' ? null : (int)$categoryId,
    $supplierId === '' ? null : (int)$supplierId,
    $name,
    $sku,
    $description !== '' ? $description : null,
    $costPrice,
    $sellingPrice,
    (int)$stockQuantity,
    (int)$reorderLevel
]);

            // Prevent duplicate form submissions
            $_SESSION['product_message'] = "Product added successfully!";

            header("Location: index.php");
            exit;

        } catch (PDOException $e) {

            error_log("Product insertion error: " . $e->getMessage());

            if ($e->getCode() === '23000') {
                $errors[] = "This SKU already exists. Please use another SKU.";
            } else {
                $errors[] = "Unable to add product. Please try again.";
            }
        }
    }
}

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Product | InsightFlow</title>

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f6fb;
            color: #1e293b;
            padding: 35px 20px;
        }

        .container {
            max-width: 850px;
            margin: auto;
        }

        .header {
            margin-bottom: 25px;
        }

        .header h1 {
            margin-bottom: 8px;
        }

        .header p {
            color: #64748b;
        }

        .form-card {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font-size: 15px;
        }

        textarea {
            resize: vertical;
            min-height: 100px;
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #2563eb;
        }

        .buttons {
            display: flex;
            gap: 12px;
            margin-top: 10px;
        }

        button, .cancel {
            padding: 12px 22px;
            border-radius: 7px;
            font-size: 15px;
            text-decoration: none;
            cursor: pointer;
        }

        button {
            background: #2563eb;
            color: white;
            border: none;
        }

        .cancel {
            background: #e2e8f0;
            color: #334155;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 15px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .required {
            color: #dc2626;
        }

        @media(max-width: 600px) {
            .form-grid {
                grid-template-columns: 1fr;
            }

            .full-width {
                grid-column: auto;
            }
        }

    </style>

</head>

<body>

<div class="container">

    <div class="header">

        <h1>Add New Product</h1>

        <p>Enter the product information below.</p>

    </div>

    <div class="form-card">

        <?php if (!empty($errors)): ?>

            <div class="error">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo escape($error); ?></p>
                <?php endforeach; ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="">

            <input type="hidden"
                   name="csrf_token"
                   value="<?php echo escape($_SESSION['csrf_token']); ?>">

            <div class="form-grid">

                <div class="form-group">

                    <label>Product Name <span class="required">*</span></label>

                    <input type="text"
                           name="product_name"
                           maxlength="150"
                           value="<?php echo escape($name); ?>"
                           placeholder="Enter product name"
                           required>

                </div>

                <div class="form-group">

                    <label>SKU <span class="required">*</span></label>

                    <input type="text"
                           name="sku"
                           maxlength="50"
                           value="<?php echo escape($sku); ?>"
                           placeholder="Example: PRD001"
                           required>

                </div>

                <div class="form-group">

                    <label>Category</label>

                    <select name="category_id">

                        <option value="">Select Category</option>

                        <?php foreach ($categories as $category): ?>

                            <option value="<?php echo (int)$category['id']; ?>"
                                <?php echo (string)$categoryId === (string)$category['id'] ? 'selected' : ''; ?>>

                                <?php echo escape($category['category_name']); ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="form-group">
    <label for="supplier_id">Supplier</label>

    <select name="supplier_id" id="supplier_id">
        <option value="">Select Supplier (Optional)</option>

        <?php foreach ($suppliers as $supplier): ?>
            <option
                value="<?php echo (int)$supplier['id']; ?>"
                <?php echo (string)$supplierId === (string)$supplier['id'] ? 'selected' : ''; ?>
            >
                <?php echo escape($supplier['supplier_name']); ?>
            </option>
        <?php endforeach; ?>

    </select>
</div>

                <div class="form-group">

                    <label>Cost Price (₹) <span class="required">*</span></label>

                    <input type="number"
                           name="cost_price"
                           min="0"
                           max="99999999.99"
                           step="0.01"
                           value="<?php echo escape($costPrice); ?>"
                           required>

                </div>

                <div class="form-group">

                    <label>Selling Price (₹) <span class="required">*</span></label>

                    <input type="number"
                           name="selling_price"
                           min="0"
                           max="99999999.99"
                           step="0.01"
                           value="<?php echo escape($sellingPrice); ?>"
                           required>

                </div>

                <div class="form-group">

                    <label>Stock Quantity <span class="required">*</span></label>

                    <input type="number"
                           name="stock_quantity"
                           min="0"
                           value="<?php echo escape($stockQuantity); ?>"
                           required>

                </div>

                <div class="form-group">

                    <label>Reorder Level</label>

                    <input type="number"
                           name="reorder_level"
                           min="0"
                           value="<?php echo escape($reorderLevel); ?>"
                           required>

                </div>

                <div class="form-group full-width">

                    <label>Description</label>

                    <textarea name="description"
                              placeholder="Enter product description"><?php echo escape($description); ?></textarea>

                </div>

            </div>

            <div class="buttons">

                <button type="submit">Save Product</button>

                <a href="index.php" class="cancel">Cancel</a>

            </div>

        </form>

    </div>

</div>

</body>
</html>
