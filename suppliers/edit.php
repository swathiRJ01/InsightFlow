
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

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: index.php");
    exit;
}

// Get supplier details
$stmt = $pdo->prepare("SELECT * FROM suppliers WHERE id = ?");
$stmt->execute([$id]);

$supplier = $stmt->fetch();

if (!$supplier) {
    header("Location: index.php");
    exit;
}

$error = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please try again.";
    } else {

        $supplier_name = trim($_POST['supplier_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if ($supplier_name === '') {
            $error = "Supplier name is required.";
        } elseif (strlen($supplier_name) > 150) {
            $error = "Supplier name cannot exceed 150 characters.";
        } elseif (strlen($email) > 150) {
            $error = "Email cannot exceed 150 characters.";
        } elseif (strlen($phone) > 20) {
            $error = "Phone number cannot exceed 20 characters.";
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } else {

            $sql = "UPDATE suppliers
                    SET supplier_name = ?,
                        email = ?,
                        phone = ?,
                        address = ?
                    WHERE id = ?";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                $supplier_name,
                $email !== '' ? $email : null,
                $phone !== '' ? $phone : null,
                $address !== '' ? $address : null,
                $id
            ]);

            $_SESSION['supplier_message'] = "Supplier updated successfully!";

            header("Location: index.php");
            exit;
        }

        // Preserve entered values if validation fails
        $supplier['supplier_name'] = $supplier_name;
        $supplier['email'] = $email;
        $supplier['phone'] = $phone;
        $supplier['address'] = $address;
    }
}

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Edit Supplier | InsightFlow</title>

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
    max-width: 750px;
    margin: auto;
}

.card {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
}

h1 {
    margin-bottom: 10px;
}

.subtitle {
    color: #64748b;
    margin-bottom: 25px;
}

.form-group {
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
    border-radius: 7px;
    font-size: 14px;
}

textarea {
    resize: vertical;
    min-height: 100px;
}

.save-btn {
    background: #2563eb;
    color: white;
    padding: 12px 22px;
    border: none;
    border-radius: 7px;
    cursor: pointer;
}

.back-btn {
    display: inline-block;
    margin-left: 10px;
    color: #2563eb;
    text-decoration: none;
}

.error {
    background: #fee2e2;
    color: #991b1b;
    padding: 12px;
    border-radius: 7px;
    margin-bottom: 20px;
}

</style>

</head>

<body>

<div class="container">

    <div class="card">

        <h1>Edit Supplier</h1>

        <p class="subtitle">
            Update the supplier details below.
        </p>

        <?php if ($error): ?>
            <div class="error">
                <?php echo escape($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo escape($_SESSION['csrf_token']); ?>"
            >

            <div class="form-group">
                <label>Supplier Name *</label>

                <input
                    type="text"
                    name="supplier_name"
                    maxlength="150"
                    value="<?php echo escape($supplier['supplier_name']); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Email</label>

                <input
                    type="email"
                    name="email"
                    maxlength="150"
                    value="<?php echo escape($supplier['email']); ?>"
                >
            </div>

            <div class="form-group">
                <label>Phone</label>

                <input
                    type="text"
                    name="phone"
                    maxlength="20"
                    value="<?php echo escape($supplier['phone']); ?>"
                >
            </div>

            <div class="form-group">
                <label>Address</label>

                <textarea name="address"><?php echo escape($supplier['address']); ?></textarea>
            </div>

            <button type="submit" class="save-btn">
                Update Supplier
            </button>

            <a href="index.php" class="back-btn">
                Cancel
            </a>

        </form>

    </div>

</div>

</body>
</html>
