
<?php

session_start();

require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

// Get success message
$message = $_SESSION['product_message'] ?? '';
unset($_SESSION['product_message']);

// Search products
$search = trim($_GET['search'] ?? '');

$sql = "SELECT
            p.id,
            p.product_name,
            p.sku,
            p.cost_price,
            p.selling_price,
            p.stock_quantity,
            p.reorder_level,
            c.category_name
        FROM products p
        LEFT JOIN categories c
        ON p.category_id = c.id";

$params = [];

if ($search !== '') {
    $sql .= " WHERE p.product_name LIKE ?
              OR p.sku LIKE ?
              OR c.category_name LIKE ?";

    $keyword = "%$search%";

    $params = [$keyword, $keyword, $keyword];
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$products = $stmt->fetchAll();

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Products | InsightFlow</title>

<style>

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
    font-family: Arial, sans-serif;
}

body {
    background: #f4f6fb;
    padding: 35px;
    color: #1e293b;
}

.container {
    max-width: 1400px;
    margin: auto;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
}

.header p {
    color: #64748b;
    margin-top: 8px;
}

.add-btn {
    background: #2563eb;
    color: white;
    padding: 12px 20px;
    border-radius: 7px;
    text-decoration: none;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
}

.search-form {
    display: flex;
    gap: 10px;
    margin-bottom: 25px;
}

.search-form input {
    flex: 1;
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
}

.search-form button {
    padding: 12px 22px;
    background: #172554;
    color: white;
    border: none;
    border-radius: 7px;
    cursor: pointer;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th, td {
    padding: 16px 12px;
    text-align: left;
    border-bottom: 1px solid #e2e8f0;
}

th {
    background: #f8fafc;
    color: #64748b;
    font-size: 13px;
}

td {
    font-size: 14px;
}

.status {
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.in-stock {
    background: #dcfce7;
    color: #166534;
}

.low-stock {
    background: #fef3c7;
    color: #92400e;
}

.out-stock {
    background: #fee2e2;
    color: #991b1b;
}

.success {
    background: #dcfce7;
    color: #166534;
    padding: 14px;
    border-radius: 7px;
    margin-bottom: 20px;
}

.empty {
    text-align: center;
    padding: 35px;
    color: #64748b;
}

@media(max-width: 600px) {
    body {
        padding: 15px;
    }

    .header {
        align-items: flex-start;
        flex-direction: column;
    }
}

</style>

</head>

<body>

<div class="container">

    <div class="header">

        <div>
            <h1>Product Management</h1>
            <p>Manage and monitor your inventory.</p>
        </div>

        <a href="add.php" class="add-btn">
            + Add Product
        </a>

    </div>

    <div class="card">

        <?php if ($message): ?>

            <div class="success">
                <?php echo escape($message); ?>
            </div>

        <?php endif; ?>

        <form method="GET" class="search-form">

            <input
                type="text"
                name="search"
                placeholder="Search by product, SKU or category..."
                value="<?php echo escape($search); ?>"
            >

            <button type="submit">Search</button>

        </form>

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Product</th>
                        <th>SKU</th>
                        <th>Category</th>
                        <th>Cost Price</th>
                        <th>Selling Price</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (count($products) > 0): ?>

                    <?php foreach ($products as $product): ?>

                        <?php

                        $stock = (int)$product['stock_quantity'];
                        $reorder = (int)$product['reorder_level'];

                        if ($stock === 0) {
                            $status = "Out of Stock";
                            $class = "out-stock";
                        } elseif ($stock <= $reorder) {
                            $status = "Low Stock";
                            $class = "low-stock";
                        } else {
                            $status = "In Stock";
                            $class = "in-stock";
                        }

                        ?>

                        <tr>

                            <td><?php echo (int)$product['id']; ?></td>

                            <td>
                                <strong>
                                    <?php echo escape($product['product_name']); ?>
                                </strong>
                            </td>

                            <td><?php echo escape($product['sku']); ?></td>

                            <td>
                                <?php echo escape($product['category_name'] ?? 'Uncategorized'); ?>
                            </td>

                            <td>
                                ₹<?php echo number_format((float)$product['cost_price'], 2); ?>
                            </td>

                            <td>
                                ₹<?php echo number_format((float)$product['selling_price'], 2); ?>
                            </td>

                            <td><?php echo $stock; ?></td>

                            <td>
                                <span class="status <?php echo $class; ?>">
                                    <?php echo $status; ?>
                                </span>
                            </td>

                            <td>
    <a href="edit.php?id=<?php echo (int)$product['id']; ?>">
        Edit
    </a>

    <form action="delete.php" method="POST"
          style="display:inline;"
          onsubmit="return confirm('Are you sure you want to delete this product?');">

        <input type="hidden" name="id"
               value="<?php echo (int)$product['id']; ?>">

        <input type="hidden" name="csrf_token"
               value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

        <button type="submit">Delete</button>

    </form>
</td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9" class="empty">
                            No products found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>
</html>
