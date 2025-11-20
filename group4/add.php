<?php
$success = "";
$error = "";

include 'db/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category = $_POST['category'];
    $name = $_POST['name'];
    $price = $_POST['price'];

    $targetDir = __DIR__ . "/uploads/";
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777);
    }

    $imageName = basename($_FILES["image"]["name"]);
    $targetFile = $targetDir . $imageName;

    if (move_uploaded_file($_FILES["image"]["tmp_name"], $targetFile)) {
        $relativePath = "uploads/" . $imageName;
        $float_price = floatval($price);
        $stmt = $conn->prepare("INSERT INTO products (category, name, price, image) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssds", $category, $name, $float_price, $relativePath);

        if ($stmt->execute()) {
            $success = "✅ Item inserted successfully!";
        } else {
            $error = "❌ Database insert failed: " . $stmt->error;
        }

        $stmt->close();
    } else {
        $error = "❌ Failed to upload image!";
    }

    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Add Product - Pastelaria Portuguesa</title>
    <link rel="stylesheet" href="css/add.css">
</head>

<body>
    <div class="headerbar">
        <h1 class="heads">Pastelaria Portuguesa Add Products</h1>
        
    </div>
    <!-- SIDEBAR MENU -->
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

    <div class="container">
        <h2>Add New Product</h2>

        <?php if ($success): ?>
            <p style="color:green;"><?php echo $success; ?></p>
        <?php endif; ?>

        <?php if ($error): ?>
            <p style="color:red;"><?php echo $error; ?></p>
        <?php endif; ?>

        <form action="" method="POST" enctype="multipart/form-data">
            <label>Category:</label>
            <select name="category" required>
                <option value="">Select category</option>
                <option value="Pastries">Pastries</option>
                <option value="Breads">Breads</option>
                <option value="Savory Items">Savory Items</option>
                <option value="Beverages">Beverages (Coffee)</option>
            </select>

            <label>Item Name:</label>
            <input type="text" name="name" required />

            <label>Price:</label>
            <input type="number" name="price" step="0.01" required />

            <label>Image:</label>
            <input type="file" name="image" accept="image/*" required />

            <button type="submit">Insert Item</button>
        </form>
    </div>
</body>

</html>