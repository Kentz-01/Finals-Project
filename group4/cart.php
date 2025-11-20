<?php
session_start();

if (!isset($_SESSION['cart'])) {
  $_SESSION['cart'] = [];
}

// Add item
if (isset($_POST['name']) && isset($_POST['price'])) {
  $item = [
    'name' => $_POST['name'],
    'price' => floatval($_POST['price'])
  ];
  $_SESSION['cart'][] = $item;
  header('Location: index.php');
  exit;
}

// Clear cart
if (isset($_POST['clear'])) {
  $_SESSION['cart'] = [];
  header('Location: index.php');
  exit;
}
