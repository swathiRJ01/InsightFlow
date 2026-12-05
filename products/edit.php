
<?php
session_start();

require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    die("Invalid product ID.");
}

// Fetch product
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    die("Product not found.");
}

// Fetch categories
$categories = $pdo->query(
    "SELECT id, category_name FROM categories ORDER BY category_name"
)->fetchAll(PDO::FETCH_ASSOC);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {
        die("Invalid request.");
    }

    $name = trim($_POST['product_name'] ?? '');
    $sku = trim($_POST['sku'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $categoryId = $_POST['category_id'] ?? '';
    $costPrice = $_POST['cost_price'] ?? '';
    $sellingPrice = $_POST['selling_price'] ?? '';
    $stock = $_POST['stock_quantity'] ?? '';
    $reorder = $_POST['reorder_level'] ?? '';

    if ($name === '') {
        $errors[] = "Product name is required.";
    }

    if ($sku === '') {
        $errors[] = "SKU is required.";
    }

    if (!is_numeric($costPrice) || $costPrice < 0 ||
        !is_numeric($sellingPrice) || $sellingPrice < 0) {
        $errors[] = "Enter valid prices.";
    }

    if (filter_var($stock, FILTER_VALIDATE_INT) === false ||
        $stock < 0 ||
        filter_var($reorder, FILTER_VALIDATE_INT) === false ||
        $reorder < 0) {
        $errors[] = "Enter valid stock quantities.";
    }

    if ($categoryId !== '') {
        $categoryCheck = $pdo->prepare(
            "SELECT id FROM categories WHERE id = ?"
        );
        $categoryCheck->execute([$categoryId]);

        if (!$categoryCheck->fetch()) {
            $errors[] = "Please select a valid category.";
        }
    }

    if (!$errors) {

        try {
            $update = $pdo->prepare(
                "UPDATE products SET
                    product_name = ?,
                    sku = ?,
                    description = ?,
                    category_id = ?,
                    cost_price = ?,
                    selling_price = ?,
                    stock_quantity = ?,
                    reorder_level = ?
                 WHERE id = ?"
            );

            $update->execute([
                $name,
                $sku,
                $description,
                $categoryId === '' ? null : $categoryId,
                $costPrice,
                $sellingPrice,
                $stock,
                $reorder,
                $id
            ]);

            $_SESSION['product_message'] =
                "Product updated successfully!";

            header("Location: index.php");
            exit;

        } catch (PDOException $e) {
            $errors[] = "Unable to update product. Check whether the SKU already exists.";
        }
    }

    // Keep submitted values when validation fails
    $product = array_merge($product, [
        'product_name' => $name,
        'sku' => $sku,
        'description' => $description,
        'category_id' => $categoryId,
        'cost_price' => $costPrice,
        'selling_price' => $sellingPrice,
        'stock_quantity' => $stock,
        'reorder_level' => $reorder
    ]);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Product | InsightFlow</title>

<style>
body {
    font-family: Arial, sans-serif;
    background: #f4f6fb;
    padding: 30px;
    color: #1e293b;
}

.container {
    max-width: 650px;
    margin: auto;
    background: white;
    padding: 30px;
    border-radius: 12px;
}

h1 {
    margin-bottom: 10px;
}

p {
    color: #64748b;
    margin-bottom: 25px;
}

label {
    display: block;
    margin-top: 17px;
    font-weight: bold;
}

input, textarea, select {
    width: 100%;
    padding: 12px;
    margin-top: 8px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    box-sizing: border-box;
}

button, .back {
    display: inline-block;
    margin-top: 22px;
    padding: 12px 20px;
    border: none;
    border-radius: 6px;
    background: #2563eb;
    color: white;
    text-decoration: none;
    cursor: pointer;
}

.error {
    background: #fee2e2;
    color: #991b1b;
    padding: 12px;
    margin-bottom: 12px;
    border-radius: 6px;
}
</style>
</head>

<body>

<div class="container">

<h1>Edit Product</h1>
<p>Update your product information.</p>

<?php foreach ($errors as $error): ?>
    <div class="error"><?php echo escape($error); ?></div>
<?php endforeach; ?>

<form method="POST">

<input type="hidden" name="csrf_token"
value="<?php echo escape($_SESSION['csrf_token']); ?>">

<label>Product Name</label>
<input type="text" name="product_name"
value="<?php echo escape($product['product_name']); ?>" required>

<label>SKU</label>
<input type="text" name="sku"
value="<?php echo escape($product['sku']); ?>" required>

<label>Description</label>
<textarea name="description"><?php
echo escape($product['description']);
?></textarea>

<label>Category</label>
<select name="category_id">
<option value="">Uncategorized</option>

<?php foreach ($categories as $category): ?>
<option value="<?php echo $category['id']; ?>"
<?php echo (string)$product['category_id'] ===
(string)$category['id'] ? 'selected' : ''; ?>>
<?php echo escape($category['category_name']); ?>
</option>
<?php endforeach; ?>

</select>

<label>Cost Price (₹)</label>
<input type="number" step="0.01" min="0"
name="cost_price"
value="<?php echo escape($product['cost_price']); ?>" required>

<label>Selling Price (₹)</label>
<input type="number" step="0.01" min="0"
name="selling_price"
value="<?php echo escape($product['selling_price']); ?>" required>

<label>Stock Quantity</label>
<input type="number" min="0" step="1"
name="stock_quantity"
value="<?php echo escape($product['stock_quantity']); ?>" required>

<label>Reorder Level</label>
<input type="number" min="0" step="1"
name="reorder_level"
value="<?php echo escape($product['reorder_level']); ?>" required>

<button type="submit">Update Product</button>

<a href="index.php" class="back">Back</a>

</form>

</div>

</body>
</html>
