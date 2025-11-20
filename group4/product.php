<?php
session_start();
include 'db/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_selected'])) {
    $ids = $_POST['ids'] ?? [];
    $ids = array_map('intval', $ids);

    if (!empty($ids)) {
        $in = implode(',', $ids);

        $res = $conn->query("SELECT image FROM products WHERE id IN ($in)");
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                if (!empty($r['image'])) {
                    $imgPath = __DIR__ . DIRECTORY_SEPARATOR . $r['image'];
                    if (file_exists($imgPath) && is_file($imgPath)) {
                        @unlink($imgPath);
                    }
                }
            }
        }

        $conn->query("DELETE FROM products WHERE id IN ($in)");
        $_SESSION['product_message'] = count($ids) . ' product(s) deleted.';
    } else {
        $_SESSION['product_message'] = 'No products selected.';
    }

    header('Location: product.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product'])) {
    $id = intval($_POST['id']);
    $name = $conn->real_escape_string(trim($_POST['name'] ?? ''));
    $category = $conn->real_escape_string(trim($_POST['category'] ?? ''));
    $price = floatval($_POST['price'] ?? 0);

    $newImagePath = '';
    if (isset($_FILES['image']) && isset($_FILES['image']['tmp_name']) && $_FILES['image']['tmp_name'] !== '') {
        $targetDir = __DIR__ . '/uploads/';
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0777);
        }
        $imageName = basename($_FILES['image']['name']);
        $targetFile = $targetDir . $imageName;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
            $newImagePath = 'uploads/' . $imageName;

            $res = $conn->query("SELECT image FROM products WHERE id = $id LIMIT 1");
            if ($res && $row = $res->fetch_assoc()) {
                if (!empty($row['image'])) {
                    $old = __DIR__ . DIRECTORY_SEPARATOR . $row['image'];
                    if (file_exists($old) && is_file($old)) {
                        @unlink($old);
                    }
                }
            }
        }
    }

    if ($newImagePath !== '') {
        $sql = "UPDATE products SET name='$name', category='$category', price=$price, image='$newImagePath' WHERE id=$id";
    } else {
        $sql = "UPDATE products SET name='$name', category='$category', price=$price WHERE id=$id";
    }

    if ($conn->query($sql)) {
        $_SESSION['product_message'] = 'Product updated successfully.';
    } else {
        $_SESSION['product_message'] = 'Failed to update product: ' . $conn->error;
    }

    header('Location: product.php');
    exit;
}

$sql = "SELECT * FROM products ORDER BY id DESC";
$products = $conn->query($sql);

$edit_product = null;
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $r = $conn->query("SELECT * FROM products WHERE id = $id LIMIT 1");
    if ($r && $r->num_rows > 0) {
        $edit_product = $r->fetch_assoc();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Products - Pastelaria Portuguesa</title>
    <link rel="stylesheet" href="css/product.css">

</head>

<body>
    <div class="headerbar">
        <h1 class="heads">Pastelaria Portuguesa - Stock Management</h1>
    </div>
    <!-- SIDEBAR NENU -->
    <input type="checkbox" id="menu-toggle" hidden>
    <label class="contmenu" for="menu-toggle">
        <div class="bar1"></div>
        <div class="bar2"></div>
        <div class="bar3"></div>
    </label>

    <div class="sidebar" id="sidebar">
        <h3>Menu</h3>
        <ul>
            <li><a href="index.php">Sales Transactions</a></li>
            <li><a href="add.php">Add Products</a></li>
            <li><a href="product.php">Products</a></li>
            <li><a href="sales-history.php">Sales History</a></li>
        </ul>
    </div>
    <!-- SIDEBAR MENU -->

    <div class="product-wrap">
        <h2>Products Management</h2>

        <?php if (!empty($_SESSION['product_message'])): ?>
            <div class="msg"><?php echo htmlspecialchars($_SESSION['product_message']);
                                unset($_SESSION['product_message']); ?></div>
        <?php endif; ?>


        <?php if ($edit_product): ?>
            <h3>Edit Product (ID: <?= (int)$edit_product['id'] ?>)</h3>
            <form action="product.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="id" value="<?= (int)$edit_product['id'] ?>">
                <label>Category:</label>
                <select name="category" required>
                    <option value="Pastries" <?= $edit_product['category'] == 'Pastries' ? 'selected' : '' ?>>Pastries</option>
                    <option value="Breads" <?= $edit_product['category'] == 'Breads' ? 'selected' : '' ?>>Breads</option>
                    <option value="Savory Items" <?= $edit_product['category'] == 'Savory Items' ? 'selected' : '' ?>>Savory Items</option>
                    <option value="Beverages" <?= $edit_product['category'] == 'Beverages' ? 'selected' : '' ?>>Beverages</option>
                </select>

                <label>Item Name:</label>
                <input type="text" name="name" value="<?= htmlspecialchars($edit_product['name']) ?>" required>

                <label>Price:</label>
                <input type="number" name="price" step="0.01" value="<?= htmlspecialchars($edit_product['price']) ?>" required>

                <label>Image (optional):</label>
                <input type="file" name="image" accept="image/*">

                <button type="submit" name="update_product" class="btn btn-edit">Update Product</button>
            </form>
            <hr>
        <?php endif; ?>

        <form method="POST">
            <button type="submit" name="delete_selected" class="btn btn-delete" style="margin-bottom:8px;">Delete Selected</button>
            <a href="add.php" class="btn btn-add" style="margin-left:8px; margin-bottom:8px; display:inline-block;">Add Products</a>
            <table>
                <thead>
                    <tr>
                        <th></th>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($products && $products->num_rows > 0): ?>
                        <?php while ($p = $products->fetch_assoc()): ?>
                            <tr>
                                <td><input type="checkbox" name="ids[]" value="<?= (int)$p['id'] ?>"></td>
                                <td><?= (int)$p['id'] ?></td>
                                <td><?php if (!empty($p['image'])): ?><img src="<?= htmlspecialchars($p['image']) ?>" class="thumb" alt="<?= htmlspecialchars($p['name']) ?>"><?php else: ?>-<?php endif; ?></td>
                                <td><?= htmlspecialchars($p['name']) ?></td>
                                <td><?= htmlspecialchars($p['category']) ?></td>
                                <td>₱<?= number_format($p['price'], 2) ?></td>
                                <td><a href="product.php?id=<?= (int)$p['id'] ?>" class="btn btn-edit">Edit</a></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7">No products found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </form>
    </div>
</body>

</html>