
<?php

session_start();

require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get success message
$message = $_SESSION['supplier_message'] ?? '';
unset($_SESSION['supplier_message']);

// Search suppliers
$search = trim($_GET['search'] ?? '');

$sql = "SELECT
            id,
            supplier_name,
            email,
            phone,
            address,
            created_at
        FROM suppliers";

$params = [];

if ($search !== '') {
    $sql .= " WHERE supplier_name LIKE ?
              OR email LIKE ?
              OR phone LIKE ?";

    $keyword = "%$search%";
    $params = [$keyword, $keyword, $keyword];
}

$sql .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$suppliers = $stmt->fetchAll();

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Suppliers | InsightFlow</title>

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
    min-width: 750px;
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

.action-link {
    color: #2563eb;
    text-decoration: none;
    margin-right: 10px;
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
            <h1>Supplier Management</h1>
            <p>Manage and monitor your suppliers.</p>
        </div>

        <a href="add.php" class="add-btn">
            + Add Supplier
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
                placeholder="Search by supplier name, email or phone..."
                value="<?php echo escape($search); ?>"
            >

            <button type="submit">Search</button>

            
            <a href="index.php">Clear Search</a>

        </form>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Supplier Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($suppliers) > 0): ?>

                    <?php foreach ($suppliers as $supplier): ?>

                        <tr>

                            <td>
                                <?php echo (int)$supplier['id']; ?>
                            </td>

                            <td>
                                <strong>
                                    <?php echo escape($supplier['supplier_name']); ?>
                                </strong>
                            </td>

                            <td>
                                <?php echo escape($supplier['email'] ?? 'N/A'); ?>
                            </td>

                            <td>
                                <?php echo escape($supplier['phone'] ?? 'N/A'); ?>
                            </td>

                            <td>
                                <?php echo escape($supplier['address'] ?? 'N/A'); ?>
                            </td>

                            <td>
    <a href="edit.php?id=<?php echo (int)$supplier['id']; ?>"
       class="action-link">
        Edit
    </a>

    <form action="delete.php" method="POST"
          style="display:inline;"
          onsubmit="return confirm('Are you sure you want to delete this supplier?');">

        <input type="hidden" name="id"
               value="<?php echo (int)$supplier['id']; ?>">

        <input type="hidden" name="csrf_token"
               value="<?php echo escape($_SESSION['csrf_token']); ?>">

        <button type="submit">Delete</button>

    </form>
</td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="empty">
                            No suppliers found.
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
