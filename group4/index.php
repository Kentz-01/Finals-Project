<?php
session_start();

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (isset($_GET['remove'])) {
    $itemIndex = $_GET['remove'];
    unset($_SESSION['cart'][$itemIndex]);
    $_SESSION['cart'] = array_values($_SESSION['cart']);
    header('Location: index.php');
    exit;
}

$subtotal = 0;
foreach ($_SESSION['cart'] as $item) {
    $subtotal += $item['price'];
}
$total = $subtotal;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Transaction - Pastelaria Portuguesa</title>
    <link rel="stylesheet" href="css/index.css">
</head>

<body>
    <div class="container">
        <!-- CART -->
        <div class="cart">
            <div class="cart-header">
                <input type="checkbox" id="menu-toggle" hidden>
                <!-- SIDEBAR MENU -->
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

                <h2>Sales Transaction</h2>

            </div>

            <div class="cart-items">
                <?php if (!empty($_SESSION['cart'])): ?>
                    <?php foreach ($_SESSION['cart'] as $index => $item): ?>
                        <div class="cart-item">
                            <span><?= htmlspecialchars($item['name']) ?></span>
                            <span>₱<?= number_format($item['price'], 2) ?></span>
                            <a href="?remove=<?= $index ?>" class="remove">✖</a>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="empty">No items in cart</p>
                <?php endif; ?>
            </div>

            <div class="cart-summary">
                <div class="summary-row">
                    <span>Items:</span>
                    <span><?= count($_SESSION['cart']) ?></span>
                </div>

                <div class="cart-summary">
                    <div class="summary-row">
                        <?php
                        if (!empty($_SESSION['cart'])) {
                            $names = array_column($_SESSION['cart'], 'name');
                            $counts = array_count_values($names);
                            $lines = [];
                            foreach ($counts as $name => $qty) {
                                $lines[] = htmlspecialchars($name) . ': ' . (int)$qty;
                            }

                            echo '<div class="cart-item-names">';
                            foreach ($lines as $line) {
                                echo $line . '<br>';
                            }
                            echo '</div>';
                        } else {
                            echo '<div class="cart-item-names"></div>';
                        }
                        ?>
                    </div>
                </div>
                <div class="summary-row total">
                    <span>Total:</span>
                    <span>₱<?= number_format($total, 2) ?></span>
                </div>

                <div class="payment-buttons">
                    <form action="cart.php" method="POST">
                        <button name="clear" class="all-payments">Clear Cart</button>
                    </form>
                    <form action="cash.php" method="POST">
                        <button type="submit" name="cash" class="cash">Cash</button>
                    </form>
                    <?php if (!empty($_SESSION['last_sale_id'])): ?>
                        <form action="receipt.php" method="POST">
                            <input type="hidden" name="sale_id" value="<?= (int)$_SESSION['last_sale_id'] ?>">
                            <button type="submit" class="receipt">Generate Receipt</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>


        <!-- MENU -->
        <div class="menu">
            <?php
            include 'db/db_connect.php';

            $search = trim($_GET['search'] ?? '');
            $selected_category = $_GET['category'] ?? 'All';

            $sql = "SELECT * FROM products WHERE 1";

            if ($selected_category !== 'All') {
                $category_safe = $conn->real_escape_string($selected_category);
                $sql .= " AND category = '$category_safe'";
            }

            if (!empty($search)) {
                $search_safe = $conn->real_escape_string($search);
                $sql .= " AND (name LIKE '%$search_safe%' OR price LIKE '%$search_safe%')";
            }

            $result = $conn->query($sql);
            ?>

            <form method="GET" class="search-filter-bar">
                <div class="menu-header">
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search product name or price...">
                    <button type="submit" class="btn-search">Search</button>
                    <a href="index.php" class="btn-reset">Reset</a>
                </div>
            </form>

            <!-- ============================================================================================================== -->
            <?php
            // get selected category
            $selected_category = isset($_GET['category']) ? $_GET['category'] : 'All';
            ?>

            <div class="categories">
                <a href="?category=All" class="category <?= $selected_category == 'All' ? 'active' : '' ?>">All</a>
                <a href="?category=Pastries" class="category <?= $selected_category == 'Pastries' ? 'active' : '' ?>">Pastries</a>
                <a href="?category=Breads" class="category <?= $selected_category == 'Breads' ? 'active' : '' ?>">Breads</a>
                <a href="?category=Savory Items" class="category <?= $selected_category == 'Savory Items' ? 'active' : '' ?>">Savory Items</a>
                <a href="?category=Beverages" class="category <?= $selected_category == 'Beverages' ? 'active' : '' ?>">Beverages</a>
            </div>

            <!-- product display -->
            <div class="products">
                <?php
                if ($result->num_rows > 0) {
                    while ($product = $result->fetch_assoc()) {
                ?>
                        <form action="cart.php" method="POST" class="product">
                            <input type="hidden" name="id" value="<?= $product['id'] ?>">
                            <input type="hidden" name="name" value="<?= htmlspecialchars($product['name']) ?>">
                            <input type="hidden" name="price" value="<?= htmlspecialchars($product['price']) ?>">
                            <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
                            <p><?= htmlspecialchars($product['name']) ?></p>
                            <span>₱<?= number_format($product['price'], 2) ?></span>
                            <button type="submit" class="add-btn">Add</button>
                        </form>

                <?php
                    }
                } else {
                    echo "<p class='no-results'>No products found for your search/filter.</p>";
                }

                $conn->close();
                ?>
            </div>
        </div>
    </div>
</body>

</html>